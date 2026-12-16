<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\RpeSource;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TrainingSession::class);

        $user = $request->user();

        $query = TrainingSession::query()
            ->with('coach')
            ->withCount([
                'attendances',
                'attendances as present_count' => fn ($q) => $q->where('status', 'present'),
            ])
            ->when($user->dojo_id !== null, fn ($q) => $q->where('dojo_id', $user->dojo_id))
            ->orderByDesc('session_date')
            ->orderByDesc('id');

        if ($type = $request->input('type')) {
            $query->where('session_type', $type);
        }

        if ($month = $request->input('month')) {
            try {
                $date = Carbon::parse($month)->startOfMonth();
                $query->whereBetween('session_date', [$date->toDateString(), $date->copy()->endOfMonth()->toDateString()]);
            } catch (\Throwable) {
                // abaikan filter bulan yang tidak valid
            }
        }

        $sessions = $query->paginate(12)->withQueryString()->through(fn (TrainingSession $session) => [
            'id' => $session->id,
            'session_date' => $session->session_date->toDateString(),
            'session_date_label' => $session->session_date->copy()->locale('id')->translatedFormat('d M Y'),
            'start_time' => $session->start_time ? substr($session->start_time, 0, 5) : null,
            'session_type' => $session->session_type,
            'session_type_label' => config('karate.session_types')[$session->session_type] ?? ucfirst($session->session_type),
            'duration_min' => $session->duration_min,
            'notes' => $session->notes,
            'coach_name' => $session->coach?->name,
            'attendances_count' => $session->attendances_count,
            'present_count' => $session->present_count,
        ]);

        return Inertia::render('TrainingSessions/Index', [
            'sessions' => $sessions,
            'filters' => [
                'type' => $request->input('type', ''),
                'month' => $request->input('month', ''),
            ],
            'options' => [
                'sessionTypes' => $this->sessionTypeOptions(),
            ],
            'can' => [
                'create' => $user->isStaff(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', TrainingSession::class);

        return Inertia::render('TrainingSessions/Create', [
            'options' => $this->formOptions($request->user()),
            'defaultDate' => now()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', TrainingSession::class);

        $user = $request->user();
        $dojoId = $this->resolveDojoId($request, $user);
        $validated = $this->validated($request, $user, null, $dojoId);
        unset($validated['dojo_id']);

        $session = TrainingSession::create([
            ...$validated,
            'dojo_id' => $dojoId,
            'coach_id' => $validated['coach_id'] ?? $user->id,
        ]);

        $this->refreshAssessmentsForPeriod(
            $session->dojo_id,
            Carbon::parse($session->session_date)->startOfMonth(),
        );

        return redirect()
            ->route('training-sessions.show', $session)
            ->with('success', 'Sesi latihan berhasil dibuat. Silakan isi kehadiran dan RPE atlet.');
    }

    public function show(Request $request, TrainingSession $session): Response
    {
        $this->authorize('view', $session);

        $session->load(['coach', 'dojo']);
        $user = $request->user();
        $canManage = $user->can('update', $session);

        $athleteQuery = Athlete::query()
            ->where('dojo_id', $session->dojo_id)
            ->with('coach')
            ->orderBy('full_name');

        if (! $canManage) {
            $athleteQuery->whereRaw('1 = 0');
        } elseif ($user->isCoach() && ! $user->isAdmin()) {
            $athleteQuery->where(function ($q) use ($user, $session): void {
                $q->where('coach_id', $user->id)
                    ->orWhereHas('attendances', fn ($att) => $att->where('training_session_id', $session->id));
            });
        }

        $athletes = $athleteQuery->get();
        $attendances = $session->attendances()->get()->keyBy('athlete_id');

        $rows = $athletes->map(function (Athlete $athlete) use ($attendances) {
            $attendance = $attendances->get($athlete->id);

            return [
                'attendance_id' => $attendance?->id,
                'athlete_id' => $athlete->id,
                'full_name' => $athlete->full_name,
                'photo_url' => $athlete->photo_url,
                'belt_rank' => $athlete->belt_rank,
                'status' => $attendance?->status->value ?? AttendanceStatus::Present->value,
                'rpe' => $attendance?->rpe,
                'rpe_source' => $attendance?->rpe_source?->value,
                'rpe_source_label' => $attendance?->rpe_source?->label(),
                'rpe_reported_at_label' => $attendance?->rpe_reported_at
                    ?->copy()->locale('id')->translatedFormat('d M Y H:i'),
                'srpe_load' => $attendance?->srpe_load,
            ];
        })->values()->all();

        return Inertia::render('TrainingSessions/Show', [
            'session' => [
                'id' => $session->id,
                'session_date' => $session->session_date->toDateString(),
                'session_date_label' => $session->session_date->copy()->locale('id')->translatedFormat('l, d F Y'),
                'start_time' => $session->start_time ? substr($session->start_time, 0, 5) : null,
                'start_time_label' => $session->startTimeLabel(),
                'session_type' => $session->session_type,
                'session_type_label' => config('karate.session_types')[$session->session_type] ?? ucfirst($session->session_type),
                'duration_min' => $session->duration_min,
                'notes' => $session->notes,
                'coach_name' => $session->coach?->name,
                'dojo_name' => $session->dojo?->name,
            ],
            'rows' => $rows,
            'statuses' => collect(AttendanceStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
            'can' => [
                'manage' => $canManage,
            ],
        ]);
    }

    public function edit(Request $request, TrainingSession $session): Response
    {
        $this->authorize('update', $session);

        return Inertia::render('TrainingSessions/Edit', [
            'session' => [
                'id' => $session->id,
                'session_date' => $session->session_date->toDateString(),
                'start_time' => $session->start_time ? substr($session->start_time, 0, 5) : null,
                'session_type' => $session->session_type,
                'duration_min' => $session->duration_min,
                'notes' => $session->notes,
                'coach_id' => $session->coach_id,
                'dojo_id' => $session->dojo_id,
            ],
            'options' => $this->formOptions($request->user(), $session),
        ]);
    }

    public function update(Request $request, TrainingSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        $user = $request->user();
        $dojoId = $user->dojo_id
            ?? ($request->filled('dojo_id') ? $request->integer('dojo_id') : $session->dojo_id);
        $validated = $this->validated($request, $user, $session, $dojoId);

        if ($user->isCoach() && ! $user->isAdmin()) {
            $validated['coach_id'] = $session->coach_id;
        }

        $dojoId = $user->dojo_id ?? ($validated['dojo_id'] ?? $session->dojo_id);
        unset($validated['dojo_id']);

        $oldDojoId = (int) $session->dojo_id;
        $oldPeriod = $session->session_date->copy()->startOfMonth();
        $newPeriod = Carbon::parse($validated['session_date'])->startOfMonth();
        $athleteIds = $session->attendances()->pluck('athlete_id')->all();

        DB::transaction(function () use ($session, $validated, $dojoId): void {
            $session->update([
                ...$validated,
                'dojo_id' => $dojoId,
                'coach_id' => $validated['coach_id'] ?? $session->coach_id,
            ]);

            $this->syncSessionLoads($session);
        });

        $targets = collect([
            [$oldDojoId, $oldPeriod],
            [$oldDojoId, $newPeriod],
            [(int) $dojoId, $oldPeriod],
            [(int) $dojoId, $newPeriod],
        ])->unique(fn (array $target) => $target[0].'|'.$target[1]->toDateString());

        foreach ($targets as [$targetDojoId, $targetPeriod]) {
            $this->refreshAssessmentsForPeriod($targetDojoId, $targetPeriod, $athleteIds);
        }

        return redirect()->route('training-sessions.show', $session)->with('success', 'Sesi latihan berhasil diperbarui.');
    }

    public function destroy(TrainingSession $session): RedirectResponse
    {
        $this->authorize('delete', $session);

        $dojoId = (int) $session->dojo_id;
        $athleteIds = $session->attendances()->pluck('athlete_id')->all();
        $period = $session->session_date->copy()->startOfMonth();

        DB::transaction(fn () => $session->delete());

        $this->refreshAssessmentsForPeriod($dojoId, $period, $athleteIds);

        return redirect()->route('training-sessions.index')->with('success', 'Sesi latihan berhasil dihapus.');
    }

    public function updateAttendance(Request $request, TrainingSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        $validated = $request->validate([
            'attendances' => ['required', 'array'],
            'attendances.*.athlete_id' => ['required', 'integer', 'exists:athletes,id'],
            'attendances.*.status' => ['required', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'attendances.*.rpe' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'attendances.*.status.in' => 'Status kehadiran tidak valid.',
            'attendances.*.rpe.min' => 'RPE minimal 1.',
            'attendances.*.rpe.max' => 'RPE maksimal 10.',
        ]);

        $user = $request->user();

        $allowedAthleteQuery = Athlete::query()->where('dojo_id', $session->dojo_id);

        if ($user->isCoach() && ! $user->isAdmin()) {
            $allowedAthleteQuery->where(function ($query) use ($user, $session): void {
                $query->where('coach_id', $user->id)
                    ->orWhereHas('attendances', fn ($attendance) => $attendance->where('training_session_id', $session->id));
            });
        }

        $allowedAthleteIds = $allowedAthleteQuery->pluck('id')->all();

        foreach ($validated['attendances'] as $index => $row) {
            if (! in_array((int) $row['athlete_id'], $allowedAthleteIds, true)) {
                throw ValidationException::withMessages([
                    "attendances.{$index}.athlete_id" => 'Atlet tidak terdaftar di dojo sesi ini.',
                ]);
            }
        }

        DB::transaction(function () use ($session, $validated): void {
            foreach ($validated['attendances'] as $row) {
                $attendance = SessionAttendance::firstOrNew([
                    'training_session_id' => $session->id,
                    'athlete_id' => $row['athlete_id'],
                ]);

                $newRpe = $row['rpe'] ?? null;
                $rpeChanged = (string) $attendance->rpe !== (string) $newRpe;

                $attendance->status = $row['status'];
                $attendance->rpe = $newRpe;

                if ($newRpe !== null && ($rpeChanged || $attendance->rpe_source === null)) {
                    $attendance->rpe_source = RpeSource::Staff;
                    $attendance->rpe_reported_at = now();
                }

                $attendance->save();
            }
        });

        $period = Carbon::parse($session->session_date)->startOfMonth();
        $athleteIds = collect($validated['attendances'])->pluck('athlete_id')->all();
        $this->refreshAssessmentsForPeriod((int) $session->dojo_id, $period, $athleteIds);

        return back()->with('success', 'Kehadiran dan RPE berhasil disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $user, ?TrainingSession $session = null, ?int $resolvedDojoId = null): array
    {
        $sessionTypes = array_keys(config('karate.session_types'));

        $validated = $request->validate([
            'session_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'session_type' => ['required', Rule::in($sessionTypes)],
            'duration_min' => ['required', 'integer', 'min:15', 'max:600'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'coach_id' => ['nullable', 'integer', 'exists:users,id'],
            'dojo_id' => ['nullable', 'integer', 'exists:dojos,id'],
        ], [
            'session_date.required' => 'Tanggal sesi wajib diisi.',
            'start_time.date_format' => 'Jam mulai harus berformat HH:MM.',
            'session_type.required' => 'Jenis latihan wajib dipilih.',
            'duration_min.required' => 'Durasi wajib diisi.',
            'duration_min.min' => 'Durasi minimal 15 menit.',
            'duration_min.max' => 'Durasi maksimal 600 menit.',
        ]);

        $targetDojoId = $resolvedDojoId
            ?? $user->dojo_id
            ?? ($validated['dojo_id'] ?? $session?->dojo_id);

        if (! empty($validated['coach_id'])) {
            $coach = User::find($validated['coach_id']);

            if (! $coach || ! $coach->isStaff() || $targetDojoId === null || (int) $coach->dojo_id !== (int) $targetDojoId) {
                throw ValidationException::withMessages(['coach_id' => 'Pelatih yang dipilih tidak valid.']);
            }
        }

        return $validated;
    }

    private function syncSessionLoads(TrainingSession $session): void
    {
        $session->attendances()->get()->each(function (SessionAttendance $attendance): void {
            $attendance->save();
        });
    }

    private function refreshAssessmentsForPeriod(?int $dojoId, Carbon $period, iterable $athleteIds = []): void
    {
        $ids = collect($athleteIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($dojoId === null && $ids->isEmpty()) {
            return;
        }

        Assessment::query()
            ->whereDate('period', $period->copy()->startOfMonth()->toDateString())
            ->where(function ($query) use ($dojoId, $ids): void {
                $hasDojo = $dojoId !== null;

                if ($hasDojo) {
                    $query->whereHas('athlete', fn ($athleteQuery) => $athleteQuery->where('dojo_id', $dojoId));
                }

                if ($ids->isNotEmpty()) {
                    $hasDojo
                        ? $query->orWhereIn('athlete_id', $ids->all())
                        : $query->whereIn('athlete_id', $ids->all());
                }
            })
            ->get()
            ->each(fn (Assessment $assessment) => $this->assessmentService->refreshComputedScores($assessment));
    }

    private function resolveDojoId(Request $request, User $user): int
    {
        if ($user->dojo_id !== null) {
            return $user->dojo_id;
        }

        $dojoId = $request->integer('dojo_id') ?: Dojo::query()->value('id');

        if (! $dojoId) {
            throw ValidationException::withMessages(['dojo_id' => 'Dojo wajib dipilih.']);
        }

        return $dojoId;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?TrainingSession $session = null): array
    {
        $dojoId = $user->dojo_id ?? $session?->dojo_id;

        return [
            'sessionTypes' => $this->sessionTypeOptions(),
            'coaches' => User::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'coach']))
                ->when($dojoId !== null, fn ($q) => $q->where('dojo_id', $dojoId))
                ->orderBy('name')
                ->get()
                ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name])
                ->values()
                ->all(),
            'dojos' => $user->isAdmin()
                ? Dojo::orderBy('name')->get()->map(fn (Dojo $d) => ['value' => $d->id, 'label' => $d->name])->values()->all()
                : [],
            'requires_dojo' => $user->isAdmin() && $user->dojo_id === null,
            'default_dojo_id' => $session?->dojo_id ?? $user->dojo_id ?? Dojo::query()->value('id'),
            'is_admin' => $user->isAdmin(),
            'current_user_id' => $user->id,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function sessionTypeOptions(): array
    {
        return collect(config('karate.session_types'))
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }
}
