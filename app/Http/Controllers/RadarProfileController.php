<?php

namespace App\Http\Controllers;

use App\Enums\Discipline;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\RadarProfile;
use App\Models\RadarProfileIndicator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RadarProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', RadarProfile::class);

        $profiles = RadarProfile::query()
            ->with(['dojo', 'axes.indicator'])
            ->when($request->user()->dojo_id !== null, fn ($q) => $q->where('dojo_id', $request->user()->dojo_id))
            ->orderBy('name')
            ->get()
            ->map(fn (RadarProfile $profile) => [
                'id' => $profile->id,
                'name' => $profile->name,
                'discipline' => $profile->discipline->value,
                'discipline_label' => $profile->discipline->label(),
                'is_default' => $profile->is_default,
                'dojo_name' => $profile->dojo?->name,
                'axes_count' => $profile->axes->count(),
                'axes_labels' => $profile->axes->map(fn ($axis) => $axis->axis_label ?: $axis->indicator?->name)->filter()->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('RadarProfiles/Index', [
            'profiles' => $profiles,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', RadarProfile::class);

        return Inertia::render('RadarProfiles/Create', $this->formOptions($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', RadarProfile::class);

        $user = $request->user();
        $validated = $this->validated($request);
        unset($validated['dojo_id']);
        $axes = $this->validatedAxes($request);
        $dojoId = $user->dojo_id ?? $request->integer('dojo_id');

        if (! $dojoId || ! Dojo::whereKey($dojoId)->exists()) {
            throw ValidationException::withMessages(['dojo_id' => 'Dojo wajib dipilih.']);
        }

        DB::transaction(function () use ($validated, $axes, $dojoId): void {
            $profile = RadarProfile::create([
                ...$validated,
                'dojo_id' => $dojoId,
            ]);

            if ($profile->is_default) {
                $this->unsetOtherDefaults($profile);
            }

            $this->syncAxes($profile, $axes);
        });

        return redirect()->route('radar-profiles.index')->with('success', 'Profil radar berhasil dibuat.');
    }

    public function edit(Request $request, RadarProfile $radarProfile): Response
    {
        $this->authorize('update', $radarProfile);
        $this->ensureScope($request->user(), $radarProfile);

        $radarProfile->load(['axes.indicator', 'dojo']);

        return Inertia::render('RadarProfiles/Edit', [
            'profile' => [
                'id' => $radarProfile->id,
                'name' => $radarProfile->name,
                'discipline' => $radarProfile->discipline->value,
                'is_default' => $radarProfile->is_default,
                'dojo_id' => $radarProfile->dojo_id,
                'dojo_name' => $radarProfile->dojo?->name,
                'axes' => $radarProfile->axes->map(fn (RadarProfileIndicator $axis) => [
                    'indicator_id' => $axis->indicator_id,
                    'axis_label' => $axis->axis_label,
                    'axis_order' => $axis->axis_order,
                ])->values()->all(),
            ],
            ...$this->formOptions($request->user(), $radarProfile),
        ]);
    }

    public function update(Request $request, RadarProfile $radarProfile): RedirectResponse
    {
        $this->authorize('update', $radarProfile);
        $this->ensureScope($request->user(), $radarProfile);

        $validated = $this->validated($request);
        unset($validated['dojo_id']);
        $axes = $this->validatedAxes($request);

        DB::transaction(function () use ($radarProfile, $validated, $axes): void {
            $radarProfile->update($validated);

            if ($radarProfile->is_default) {
                $this->unsetOtherDefaults($radarProfile);
            }

            $radarProfile->axes()->delete();
            $this->syncAxes($radarProfile, $axes);
        });

        return redirect()->route('radar-profiles.index')->with('success', 'Profil radar berhasil diperbarui.');
    }

    public function destroy(Request $request, RadarProfile $radarProfile): RedirectResponse
    {
        $this->authorize('delete', $radarProfile);
        $this->ensureScope($request->user(), $radarProfile);

        $radarProfile->delete();

        return redirect()->route('radar-profiles.index')->with('success', 'Profil radar berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?RadarProfile $profile = null): array
    {
        $selectedIds = $profile
            ? $profile->axes->pluck('indicator_id')->all()
            : [];

        $indicators = Indicator::query()
            ->with('category')
            ->where(function ($query) use ($selectedIds): void {
                $query->where('is_active', true);

                if ($selectedIds !== []) {
                    $query->orWhereIn('id', $selectedIds);
                }
            })
            ->get()
            ->sortBy(fn (Indicator $i) => sprintf('%03d-%s', $i->category?->sort_order ?? 99, $i->name))
            ->map(fn (Indicator $indicator) => [
                'value' => $indicator->id,
                'label' => $indicator->name.' ('.$indicator->category?->name.')',
                'is_active' => $indicator->is_active,
            ])
            ->values()
            ->all();

        return [
            'options' => [
                'indicators' => $indicators,
                'disciplines' => collect(Discipline::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'dojos' => Dojo::query()
                    ->when($user->dojo_id !== null, fn ($q) => $q->whereKey($user->dojo_id))
                    ->orderBy('name')
                    ->get()
                    ->map(fn ($d) => ['value' => $d->id, 'label' => $d->name])
                    ->values()
                    ->all(),
                'default_dojo_id' => $profile?->dojo_id ?? $user->dojo_id ?? Dojo::query()->value('id'),
                'requires_dojo' => $user->isAdmin() && $user->dojo_id === null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'discipline' => ['required', Rule::in(array_column(Discipline::cases(), 'value'))],
            'is_default' => ['nullable', 'boolean'],
            'dojo_id' => ['nullable', 'integer', 'exists:dojos,id'],
        ], [
            'name.required' => 'Nama profil wajib diisi.',
            'discipline.required' => 'Disiplin wajib dipilih.',
        ]) + ['is_default' => false];
    }

    /**
     * @return list<array{indicator_id: int, axis_label: ?string, axis_order: int}>
     */
    private function validatedAxes(Request $request): array
    {
        $validated = $request->validate([
            'axes' => ['required', 'array', 'min:6', 'max:8'],
            'axes.*.indicator_id' => ['required', 'integer', 'distinct', 'exists:indicators,id'],
            'axes.*.axis_label' => ['nullable', 'string', 'max:100'],
        ], [
            'axes.required' => 'Sumbu indikator wajib dipilih.',
            'axes.min' => 'Profil radar harus memiliki minimal 6 sumbu indikator.',
            'axes.max' => 'Profil radar maksimal memiliki 8 sumbu indikator.',
            'axes.*.indicator_id.required' => 'Indikator sumbu wajib dipilih.',
            'axes.*.indicator_id.distinct' => 'Indikator tidak boleh dipilih lebih dari satu kali.',
            'axes.*.indicator_id.exists' => 'Indikator yang dipilih tidak ditemukan.',
        ]);

        $axes = [];
        foreach ($validated['axes'] as $index => $axis) {
            $axes[] = [
                'indicator_id' => (int) $axis['indicator_id'],
                'axis_label' => filled($axis['axis_label'] ?? null) ? trim((string) $axis['axis_label']) : null,
                'axis_order' => $index + 1,
            ];
        }

        return $axes;
    }

    private function syncAxes(RadarProfile $profile, array $axes): void
    {
        foreach ($axes as $axis) {
            $profile->axes()->create($axis);
        }
    }

    private function unsetOtherDefaults(RadarProfile $profile): void
    {
        RadarProfile::query()
            ->where('dojo_id', $profile->dojo_id)
            ->where('discipline', $profile->discipline->value)
            ->whereKeyNot($profile->id)
            ->update(['is_default' => false]);
    }

    private function ensureScope(User $user, RadarProfile $profile): void
    {
        if ($user->dojo_id !== null && $profile->dojo_id !== $user->dojo_id) {
            abort(403);
        }
    }
}
