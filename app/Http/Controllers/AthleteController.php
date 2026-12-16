<?php

namespace App\Http\Controllers;

use App\Enums\AthleteStatus;
use App\Enums\Discipline;
use App\Enums\EventType;
use App\Enums\Gender;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\AthleteEvent;
use App\Models\AthleteGuardian;
use App\Models\AthleteTarget;
use App\Models\CoachNote;
use App\Models\Dojo;
use App\Models\MonthlyReport;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AthleteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Athlete::class);

        $user = $request->user();

        $query = Athlete::query()
            ->with('coach')
            ->when($user->isAdmin() && $user->dojo_id !== null, fn ($q) => $q->where('dojo_id', $user->dojo_id))
            ->when($user->isCoach() && ! $user->isAdmin(), fn ($q) => $q->where('coach_id', $user->id));

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($inner) use ($search): void {
                $inner->where('full_name', 'like', "%{$search}%")
                    ->orWhere('belt_rank', 'like', "%{$search}%");
            });
        }

        if ($belt = $request->input('belt')) {
            $query->where('belt_rank', $belt);
        }

        if ($discipline = $request->input('discipline')) {
            $query->where('discipline', $discipline);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $sort = $request->input('sort', 'name_asc');
        $scoreSubquery = Assessment::query()
            ->select('overall_score')
            ->whereColumn('athlete_id', 'athletes.id')
            ->where('status', 'final')
            ->whereNotNull('overall_score')
            ->orderByDesc('period')
            ->limit(1);

        match ($sort) {
            'name_desc' => $query->orderByDesc('full_name'),
            'birth_asc' => $query->orderBy('birth_date'),
            'birth_desc' => $query->orderByDesc('birth_date'),
            'newest' => $query->orderByDesc('created_at'),
            'score_desc' => $query->orderByDesc($scoreSubquery),
            'score_asc' => $query->orderBy($scoreSubquery),
            default => $query->orderBy('full_name'),
        };

        $athletes = $query->paginate(12)->withQueryString();

        $athletes->through(function (Athlete $athlete) {
            $latest = $athlete->latestFinalAssessment();

            return [
                'id' => $athlete->id,
                'full_name' => $athlete->full_name,
                'birth_date' => $athlete->birth_date->toDateString(),
                'age' => $athlete->age,
                'gender' => $athlete->gender->value,
                'gender_label' => $athlete->gender->label(),
                'weight_kg' => (float) $athlete->weight_kg,
                'belt_rank' => $athlete->belt_rank,
                'discipline' => $athlete->discipline->value,
                'discipline_label' => $athlete->discipline->label(),
                'status' => $athlete->status->value,
                'status_label' => $athlete->status->label(),
                'photo_url' => $athlete->photo_url,
                'coach_name' => $athlete->coach?->name,
                'latest_score' => $latest?->overall_score !== null ? (float) $latest->overall_score : null,
                'latest_period' => $latest?->period?->copy()->locale('id')->translatedFormat('M Y'),
            ];
        });

        return Inertia::render('Athletes/Index', [
            'athletes' => $athletes,
            'filters' => [
                'search' => $request->input('search', ''),
                'belt' => $request->input('belt', ''),
                'discipline' => $request->input('discipline', ''),
                'status' => $request->input('status', ''),
                'sort' => $sort,
            ],
            'options' => [
                'belts' => config('karate.belt_ranks'),
                'disciplines' => collect(Discipline::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
                'statuses' => collect(AthleteStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
                'sorts' => [
                    ['value' => 'name_asc', 'label' => 'Nama A-Z'],
                    ['value' => 'name_desc', 'label' => 'Nama Z-A'],
                    ['value' => 'birth_asc', 'label' => 'Usia tertua'],
                    ['value' => 'birth_desc', 'label' => 'Usia termuda'],
                    ['value' => 'score_desc', 'label' => 'Skor tertinggi'],
                    ['value' => 'score_asc', 'label' => 'Skor terendah'],
                    ['value' => 'newest', 'label' => 'Terbaru ditambahkan'],
                ],
            ],
            'can' => [
                'create' => $user->isStaff(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Athlete::class);

        return Inertia::render('Athletes/Create', $this->formOptions($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Athlete::class);

        $user = $request->user();
        $validated = $this->validateAthlete($request, null, $user);
        $validated['dojo_id'] = $this->resolveDojoId($request, $user);

        if ($user->isCoach() && ! $user->isAdmin()) {
            $validated['coach_id'] = $user->id;
        }

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('athletes', 'public');
        }

        unset($validated['photo'], $validated['guardians']);

        $athlete = DB::transaction(function () use ($validated, $request): Athlete {
            $athlete = Athlete::create($validated);
            $this->syncGuardians($athlete, $request->input('guardians', []));

            return $athlete;
        });

        return redirect()->route('athletes.show', $athlete)->with('success', 'Atlet berhasil ditambahkan.');
    }

    public function show(Request $request, Athlete $athlete, AnalyticsService $analytics): Response
    {
        $this->authorize('view', $athlete);

        $user = $request->user();
        $isStaffViewer = $user->isStaff();
        $canManage = $user->can('update', $athlete);

        $athlete->load(['dojo', 'coach', 'user', 'guardianUsers']);
        $hasGuardianConsent = $athlete->guardians()->whereNotNull('consent_given_at')->exists();

        $period = $request->string('period')->value() ?: null;
        $compare = $request->string('compare')->value() ?: null;

        $radar = $analytics->radarData($athlete, $period, $compare);
        $trend = $analytics->trendData($athlete, 12);
        $training = $analytics->trainingData($athlete);

        $assessmentsQuery = $athlete->assessments()
            ->with(['scores.indicator', 'assessedBy'])
            ->orderByDesc('period');

        if (! $isStaffViewer) {
            $assessmentsQuery->where('status', 'final');
        }

        $assessments = $assessmentsQuery->get()->map(function (Assessment $assessment) use ($user) {
            $canEdit = $user->can('update', $assessment);
            $canDelete = $user->can('delete', $assessment);

            return [
                'id' => $assessment->id,
                'period' => $assessment->period->toDateString(),
                'period_label' => $assessment->period->copy()->locale('id')->translatedFormat('F Y'),
                'phase' => $assessment->phase?->value,
                'phase_label' => $assessment->phase?->label(),
                'status' => $assessment->status->value,
                'status_label' => $assessment->status->label(),
                'overall_score' => $assessment->overall_score !== null ? (float) $assessment->overall_score : null,
                'notes' => $assessment->notes,
                'assessed_by' => $assessment->assessedBy?->name,
                'scores' => $assessment->scores->map(fn ($score) => [
                    'indicator_id' => $score->indicator_id,
                    'indicator_name' => $score->indicator?->name,
                    'unit' => $score->indicator?->unit,
                    'raw_value' => (float) $score->raw_value,
                    'normalized_score' => (float) $score->normalized_score,
                ])->values()->all(),
                'can_edit' => $canEdit,
                'can_delete' => $canDelete,
            ];
        })->values()->all();

        $notesQuery = $athlete->coachNotes()
            ->with(['author', 'session'])
            ->orderByDesc('created_at');

        if (! $isStaffViewer) {
            $notesQuery->where('is_shared', true);
        }

        $notes = $notesQuery->get()->map(fn (CoachNote $note) => [
            'id' => $note->id,
            'body' => $note->body,
            'is_shared' => $note->is_shared,
            'video_url' => $note->video_url,
            'video_timestamp' => $note->video_timestamp,
            'author_name' => $note->author?->name,
            'session_id' => $note->training_session_id,
            'session_label' => $note->session
                ? $note->session->session_date->copy()->locale('id')->translatedFormat('d M Y').' · '.$note->session->session_type
                : null,
            'created_at_label' => $note->created_at->copy()->locale('id')->translatedFormat('d M Y H:i'),
            'can_edit' => $user->can('update', $note),
            'can_delete' => $user->can('delete', $note),
        ])->values()->all();

        $events = $athlete->events()
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (AthleteEvent $event) => [
                'id' => $event->id,
                'type' => $event->type->value,
                'type_label' => $event->type->label(),
                'title' => $event->title,
                'start_date' => $event->start_date->toDateString(),
                'start_date_label' => $event->start_date->copy()->locale('id')->translatedFormat('d M Y'),
                'end_date' => $event->end_date?->toDateString(),
                'end_date_label' => $event->end_date?->copy()->locale('id')->translatedFormat('d M Y'),
                'result' => $event->result,
                'notes' => $event->notes,
                'can_edit' => $user->can('update', $event),
                'can_delete' => $user->can('delete', $event),
            ])
            ->values()
            ->all();

        $periodDate = Carbon::parse($radar['period']['value'])->startOfMonth();

        $targets = $athlete->targets()
            ->whereIn('indicator_id', collect($radar['axes'])->pluck('indicator_id'))
            ->whereDate('valid_from', '<=', $periodDate->toDateString())
            ->where(function ($query) use ($periodDate): void {
                $query->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $periodDate->toDateString());
            })
            ->orderByDesc('valid_from')
            ->get()
            ->groupBy('indicator_id')
            ->map(fn ($group) => $group->first())
            ->map(fn (AthleteTarget $target) => [
                'target_score' => (float) $target->target_score,
                'valid_from' => $target->valid_from->toDateString(),
                'valid_until' => $target->valid_until?->toDateString(),
            ])->all();

        $reports = $athlete->reports()
            ->orderByDesc('period')
            ->get()
            ->map(fn (MonthlyReport $report) => [
                'id' => $report->id,
                'period' => $report->period->toDateString(),
                'period_label' => $report->period->copy()->locale('id')->translatedFormat('F Y'),
                'generated_at_label' => $report->generated_at->copy()->locale('id')->translatedFormat('d M Y H:i'),
                'download_url' => route('reports.download', $report),
            ])
            ->values()
            ->all();

        return Inertia::render('Athletes/Show', [
            'athlete' => [
                'id' => $athlete->id,
                'full_name' => $athlete->full_name,
                'birth_date' => $athlete->birth_date->toDateString(),
                'age' => $athlete->age,
                'gender' => $athlete->gender->value,
                'gender_label' => $athlete->gender->label(),
                'weight_kg' => (float) $athlete->weight_kg,
                'belt_rank' => $athlete->belt_rank,
                'discipline' => $athlete->discipline->value,
                'discipline_label' => $athlete->discipline->label(),
                'status' => $athlete->status->value,
                'status_label' => $athlete->status->label(),
                'photo_url' => $athlete->photo_url,
                'dojo_name' => $athlete->dojo?->name,
                'coach_name' => $athlete->coach?->name,
                'account_email' => $athlete->user?->email,
                'is_minor' => $athlete->isMinor(),
                'has_guardian_consent' => $hasGuardianConsent,
                'guardians' => $athlete->guardianUsers->map(fn (User $guardian) => [
                    'id' => $guardian->id,
                    'name' => $guardian->name,
                    'email' => $guardian->email,
                    'relationship' => $guardian->pivot->relationship,
                    'has_consent' => $guardian->pivot->consent_given_at !== null,
                    'consent_given_at_label' => $guardian->pivot->consent_given_at
                        ? Carbon::parse($guardian->pivot->consent_given_at)->locale('id')->translatedFormat('d M Y H:i')
                        : null,
                ])->values()->all(),
            ],
            'radar' => $radar,
            'trend' => $trend,
            'training' => $training,
            'assessments' => $assessments,
            'notes' => $notes,
            'events' => $events,
            'targets' => $targets,
            'reports' => $reports,
            'sessions' => TrainingSession::query()
                ->where('dojo_id', $athlete->dojo_id)
                ->orderByDesc('session_date')
                ->limit(30)
                ->get()
                ->map(fn (TrainingSession $session) => [
                    'id' => $session->id,
                    'session_date' => $session->session_date->toDateString(),
                    'label' => $session->session_date->copy()->locale('id')->translatedFormat('d M Y').' · '.$session->session_type,
                ])->values()->all(),
            'permissions' => [
                'can_update' => $canManage,
                'can_delete' => $user->can('delete', $athlete),
                'can_create_assessment' => $user->can('create', [Assessment::class, $athlete]),
                'can_manage_targets' => $canManage,
                'can_manage_events' => $canManage,
                'can_create_notes' => $canManage,
                'can_record_wellness' => $user->isAthlete() && $athlete->user_id === $user->id,
                'can_update_own_rpe' => $user->isAthlete() && $athlete->user_id === $user->id,
                'can_give_consent' => $user->isParent()
                    && $athlete->isMinor()
                    && $athlete->isGuardian($user)
                    && ! $hasGuardianConsent,
            ],
            'defaultPeriod' => $periodDate->toDateString(),
            'periodLabel' => $analytics->periodLabel($periodDate),
            'sessionTypes' => config('karate.session_types'),
            'beltRanks' => config('karate.belt_ranks'),
            'eventTypes' => collect(EventType::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
            'today' => now()->toDateString(),
        ]);
    }

    public function recordGuardianConsent(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('consent', $athlete);

        $updated = $athlete->guardians()
            ->where('user_id', $request->user()->id)
            ->whereNull('consent_given_at')
            ->update(['consent_given_at' => now()]);

        return back()->with(
            'success',
            $updated > 0
                ? 'Persetujuan orang tua/wali berhasil dicatat.'
                : 'Persetujuan orang tua/wali sudah tercatat sebelumnya.',
        );
    }

    public function edit(Request $request, Athlete $athlete): Response
    {
        $this->authorize('update', $athlete);

        $athlete->load('guardianUsers');

        return Inertia::render('Athletes/Edit', [
            'athlete' => [
                ...$athlete->only([
                    'id', 'full_name', 'gender', 'weight_kg', 'belt_rank', 'discipline', 'status', 'coach_id', 'user_id', 'photo_url', 'dojo_id',
                    'load_spike_threshold', 'load_spike_min_load',
                ]),
                'birth_date' => $athlete->birth_date->toDateString(),
                'gender' => $athlete->gender->value,
                'discipline' => $athlete->discipline->value,
                'status' => $athlete->status->value,
                'weight_kg' => (float) $athlete->weight_kg,
                'guardians' => $athlete->guardianUsers->map(fn (User $g) => [
                    'user_id' => $g->id,
                    'relationship' => $g->pivot->relationship,
                ])->values()->all(),
            ],
            ...$this->formOptions($request->user(), $athlete),
        ]);
    }

    public function update(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('update', $athlete);

        $user = $request->user();
        $validated = $this->validateAthlete($request, $athlete, $user);

        if ($user->isCoach() && ! $user->isAdmin()) {
            $validated['coach_id'] = $athlete->coach_id;
        }

        $validated['dojo_id'] = $user->dojo_id ?? ($validated['dojo_id'] ?? $athlete->dojo_id);

        if ($request->hasFile('photo')) {
            if ($athlete->photo_path) {
                Storage::disk('public')->delete($athlete->photo_path);
            }
            $validated['photo_path'] = $request->file('photo')->store('athletes', 'public');
        }

        unset($validated['photo'], $validated['guardians']);

        DB::transaction(function () use ($athlete, $validated, $request): void {
            $athlete->update($validated);
            $this->syncGuardians($athlete, $request->input('guardians', []));
        });

        return redirect()->route('athletes.show', $athlete)->with('success', 'Data atlet berhasil diperbarui.');
    }

    public function destroy(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('delete', $athlete);

        $athlete->delete();

        return redirect()->route('athletes.index')->with('success', 'Atlet berhasil dihapus (data tetap tersimpan sebagai arsip).');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?Athlete $athlete = null): array
    {
        $dojoId = $user->dojo_id ?? $athlete?->dojo_id;

        $staff = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'coach']))
            ->when($dojoId !== null, fn ($q) => $q->where('dojo_id', $dojoId))
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name]);

        $athleteUsers = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'athlete'))
            ->when($dojoId !== null, fn ($q) => $q->where('dojo_id', $dojoId))
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name.' ('.$u->email.')']);

        $parentUsers = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'parent'))
            ->when($dojoId !== null, fn ($q) => $q->where('dojo_id', $dojoId))
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name.' ('.$u->email.')']);

        return [
            'options' => [
                'coaches' => $staff,
                'athleteUsers' => $athleteUsers,
                'parentUsers' => $parentUsers,
                'dojos' => $user->isAdmin()
                    ? Dojo::orderBy('name')->get()->map(fn (Dojo $d) => ['value' => $d->id, 'label' => $d->name])
                    : [],
                'belts' => config('karate.belt_ranks'),
                'genders' => collect(Gender::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'disciplines' => collect(Discipline::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'statuses' => collect(AthleteStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
                'default_dojo_id' => $athlete?->dojo_id ?? $dojoId ?? Dojo::query()->value('id'),
                'requires_dojo' => $user->isAdmin() && $user->dojo_id === null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAthlete(Request $request, ?Athlete $athlete, User $user): array
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(array_column(Gender::cases(), 'value'))],
            'weight_kg' => ['required', 'numeric', 'min:10', 'max:300'],
            'belt_rank' => ['required', 'string', 'max:50'],
            'discipline' => ['required', Rule::in(array_column(Discipline::cases(), 'value'))],
            'status' => ['required', Rule::in(array_column(AthleteStatus::cases(), 'value'))],
            'load_spike_threshold' => ['nullable', 'numeric', 'min:0.05', 'max:1.00'],
            'load_spike_min_load' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'coach_id' => ['nullable', 'integer', 'exists:users,id'],
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('athletes', 'user_id')->ignore($athlete?->id),
            ],
            'dojo_id' => [
                $user->isAdmin() && $user->dojo_id === null && $athlete === null ? 'required' : 'nullable',
                'integer',
                'exists:dojos,id',
            ],
            'photo' => ['nullable', 'image', 'max:2048'],
            'guardians' => ['nullable', 'array'],
            'guardians.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'guardians.*.relationship' => ['required', 'string', 'max:50'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'weight_kg.numeric' => 'Berat badan harus berupa angka.',
            'belt_rank.required' => 'Sabuk wajib dipilih.',
            'guardians.*.user_id.required' => 'Akun orang tua/wali wajib dipilih.',
            'guardians.*.relationship.required' => 'Hubungan dengan atlet wajib diisi.',
            'load_spike_threshold.numeric' => 'Ambang lonjakan beban harus berupa angka desimal (contoh 0,30).',
            'load_spike_threshold.min' => 'Ambang lonjakan beban minimal 5%.',
            'load_spike_threshold.max' => 'Ambang lonjakan beban maksimal 100%.',
            'load_spike_min_load.integer' => 'Ambang beban baru harus berupa angka bulat.',
            'load_spike_min_load.min' => 'Ambang beban baru tidak boleh negatif.',
            'load_spike_min_load.max' => 'Ambang beban baru maksimal 20.000 AU.',
        ]);

        $targetDojoId = $user->dojo_id ?? ($validated['dojo_id'] ?? $athlete?->dojo_id);

        if (! empty($validated['coach_id'])) {
            $coach = User::find($validated['coach_id']);
            $isStaff = $coach && $coach->isStaff();
            $sameDojo = $coach && $targetDojoId !== null && (int) $coach->dojo_id === (int) $targetDojoId;

            if (! $isStaff || ! $sameDojo) {
                throw ValidationException::withMessages(['coach_id' => 'Pelatih yang dipilih tidak valid untuk dojo ini.']);
            }
        }

        if (! empty($validated['user_id'])) {
            $athleteUser = User::find($validated['user_id']);
            $isAthlete = $athleteUser && $athleteUser->isAthlete();
            $sameDojo = $athleteUser && $targetDojoId !== null && (int) $athleteUser->dojo_id === (int) $targetDojoId;

            if (! $isAthlete || ! $sameDojo) {
                throw ValidationException::withMessages(['user_id' => 'Akun atlet tidak valid untuk dojo ini.']);
            }
        }

        foreach ($request->input('guardians', []) as $index => $guardian) {
            $guardianUser = User::find($guardian['user_id'] ?? null);

            if (! $guardianUser || ! $guardianUser->isParent()) {
                throw ValidationException::withMessages(["guardians.{$index}.user_id" => 'Akun yang dipilih bukan akun orang tua/wali.']);
            }

            if ($targetDojoId === null || (int) $guardianUser->dojo_id !== (int) $targetDojoId) {
                throw ValidationException::withMessages(["guardians.{$index}.user_id" => 'Akun orang tua/wali berada di dojo yang berbeda.']);
            }
        }

        return $validated;
    }

    private function resolveDojoId(Request $request, User $user): int
    {
        if ($user->dojo_id !== null) {
            return $user->dojo_id;
        }

        $requested = $request->integer('dojo_id');

        if (! $requested) {
            throw ValidationException::withMessages(['dojo_id' => 'Dojo wajib dipilih.']);
        }

        return $requested;
    }

    private function syncGuardians(Athlete $athlete, array $guardians): void
    {
        $incoming = collect($guardians)
            ->filter(fn ($item) => ! empty($item['user_id']))
            ->mapWithKeys(fn ($item) => [(int) $item['user_id'] => $item['relationship'] ?? 'Wali']);

        $athlete->guardians()->whereNotIn('user_id', $incoming->keys()->all() ?: [0])->delete();

        foreach ($incoming as $userId => $relationship) {
            AthleteGuardian::updateOrCreate(
                ['athlete_id' => $athlete->id, 'user_id' => $userId],
                ['relationship' => $relationship],
            );
        }
    }
}
