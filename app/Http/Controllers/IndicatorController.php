<?php

namespace App\Http\Controllers;

use App\Enums\DisciplineScope;
use App\Enums\IndicatorDirection;
use App\Enums\InputType;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Models\IndicatorNorm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IndicatorController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Indicator::class);

        $indicators = Indicator::query()
            ->with(['category', 'norms'])
            ->withCount(['scores', 'targets', 'radarProfileIndicators'])
            ->get()
            ->sortBy(fn (Indicator $indicator) => sprintf('%03d-%s', $indicator->category?->sort_order ?? 99, $indicator->name))
            ->map(fn (Indicator $indicator) => [
                'id' => $indicator->id,
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'guidance' => $indicator->guidance,
                'category' => $indicator->category?->name,
                'category_code' => $indicator->category?->code,
                'direction' => $indicator->direction->value,
                'direction_label' => $indicator->direction->label(),
                'input_type' => $indicator->input_type->value,
                'input_type_label' => $indicator->input_type->label(),
                'discipline_scope' => $indicator->discipline_scope->value,
                'discipline_scope_label' => $indicator->discipline_scope->label(),
                'default_weight' => (float) $indicator->default_weight,
                'is_active' => $indicator->is_active,
                'norms_count' => $indicator->norms->count(),
                'is_used' => ($indicator->scores_count + $indicator->targets_count + $indicator->radar_profile_indicators_count) > 0,
            ])
            ->values()
            ->all();

        return Inertia::render('Indicators/Index', [
            'indicators' => $indicators,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Indicator::class);

        return Inertia::render('Indicators/Create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Indicator::class);

        $validated = $this->validated($request);
        $norms = $this->validatedNorms($request);

        DB::transaction(function () use ($validated, $norms): void {
            $indicator = Indicator::create($validated);

            foreach ($norms as $norm) {
                $indicator->norms()->create($norm);
            }
        });

        return redirect()->route('indicators.index')->with('success', 'Indikator berhasil ditambahkan.');
    }

    public function edit(Indicator $indicator): Response
    {
        $this->authorize('update', $indicator);

        $indicator->load('norms');

        return Inertia::render('Indicators/Edit', [
            'indicator' => [
                'id' => $indicator->id,
                'category_id' => $indicator->category_id,
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'guidance' => $indicator->guidance,
                'direction' => $indicator->direction->value,
                'input_type' => $indicator->input_type->value,
                'discipline_scope' => $indicator->discipline_scope->value,
                'default_weight' => (float) $indicator->default_weight,
                'is_active' => $indicator->is_active,
                'norms' => $indicator->norms->map(fn (IndicatorNorm $norm) => [
                    'id' => $norm->id,
                    'gender' => $norm->gender,
                    'age_min' => $norm->age_min,
                    'age_max' => $norm->age_max,
                    'weight_class' => $norm->weight_class,
                    'worst_value' => (float) $norm->worst_value,
                    'best_value' => (float) $norm->best_value,
                ])->values()->all(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Indicator $indicator): RedirectResponse
    {
        $this->authorize('update', $indicator);

        $validated = $this->validated($request, $indicator);
        $norms = $request->has('norms') ? $this->validatedNorms($request) : null;

        DB::transaction(function () use ($indicator, $validated, $norms): void {
            $indicator->update($validated);

            if ($norms === null) {
                return;
            }

            $submittedIds = collect($norms)->pluck('id')->filter()->all();

            $indicator->norms()->whereNotIn('id', $submittedIds ?: [0])->delete();

            foreach ($norms as $norm) {
                $id = $norm['id'] ?? null;
                unset($norm['id']);

                if ($id) {
                    $existing = $indicator->norms()->whereKey($id)->first();

                    if ($existing) {
                        $existing->update($norm);

                        continue;
                    }
                }

                $indicator->norms()->create($norm);
            }
        });

        return redirect()->route('indicators.index')->with('success', 'Indikator dan norma berhasil diperbarui.');
    }

    public function destroy(Indicator $indicator): RedirectResponse
    {
        $this->authorize('delete', $indicator);

        if ($indicator->isUsed()) {
            return back()->with('error', 'Indikator sudah dipakai pada penilaian, target, atau profil radar. Nonaktifkan indikator ini alih-alih menghapusnya.');
        }

        $indicator->delete();

        return redirect()->route('indicators.index')->with('success', 'Indikator berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => IndicatorCategory::orderBy('sort_order')->get()->map(fn ($c) => [
                'value' => $c->id,
                'label' => $c->name,
                'code' => $c->code,
            ])->values()->all(),
            'options' => [
                'directions' => collect(IndicatorDirection::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'inputTypes' => collect(InputType::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'scopes' => collect(DisciplineScope::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'genders' => [
                    ['value' => 'ALL', 'label' => 'Semua'],
                    ['value' => 'M', 'label' => 'Laki-laki'],
                    ['value' => 'F', 'label' => 'Perempuan'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Indicator $indicator = null): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:indicator_categories,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('indicators', 'code')->ignore($indicator?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'guidance' => ['nullable', 'string', 'max:2000'],
            'direction' => ['required', Rule::in(array_column(IndicatorDirection::cases(), 'value'))],
            'input_type' => ['required', Rule::in(array_column(InputType::cases(), 'value'))],
            'discipline_scope' => ['required', Rule::in(array_column(DisciplineScope::cases(), 'value'))],
            'default_weight' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'code.required' => 'Kode indikator wajib diisi.',
            'code.unique' => 'Kode indikator sudah digunakan.',
            'code.alpha_dash' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'name.required' => 'Nama indikator wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'default_weight.min' => 'Bobot minimal 0,1.',
        ]);

        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($indicator?->is_active ?? true);

        return $validated;
    }

    /**
     * @return list<array{id?: int|null, gender: string, age_min: int, age_max: int, weight_class: ?string, worst_value: float, best_value: float}>
     */
    private function validatedNorms(Request $request): array
    {
        $validated = $request->validate([
            'norms' => ['nullable', 'array'],
            'norms.*.id' => ['nullable', 'integer'],
            'norms.*.gender' => ['required', Rule::in(['M', 'F', 'ALL'])],
            'norms.*.age_min' => ['required', 'integer', 'min:0', 'max:120'],
            'norms.*.age_max' => ['required', 'integer', 'min:0', 'max:120'],
            'norms.*.weight_class' => ['nullable', 'string', 'max:50'],
            'norms.*.worst_value' => ['required', 'numeric'],
            'norms.*.best_value' => ['required', 'numeric'],
        ], [
            'norms.*.gender.required' => 'Jenis kelamin norma wajib dipilih.',
            'norms.*.worst_value.required' => 'Nilai terburuk wajib diisi.',
            'norms.*.best_value.required' => 'Nilai terbaik wajib diisi.',
        ]);

        $norms = [];

        foreach ($validated['norms'] ?? [] as $index => $row) {
            if ((int) $row['age_max'] < (int) $row['age_min']) {
                throw ValidationException::withMessages([
                    "norms.{$index}.age_max" => 'Usia maksimal tidak boleh kurang dari usia minimal.',
                ]);
            }

            if ((float) $row['best_value'] === (float) $row['worst_value']) {
                throw ValidationException::withMessages([
                    "norms.{$index}.best_value" => 'Nilai terbaik dan terburuk tidak boleh sama.',
                ]);
            }

            $norms[] = [
                'id' => $row['id'] ?? null,
                'gender' => $row['gender'],
                'age_min' => (int) $row['age_min'],
                'age_max' => (int) $row['age_max'],
                'weight_class' => filled($row['weight_class'] ?? null) ? trim((string) $row['weight_class']) : null,
                'worst_value' => (float) $row['worst_value'],
                'best_value' => (float) $row['best_value'],
            ];
        }

        return $norms;
    }
}
