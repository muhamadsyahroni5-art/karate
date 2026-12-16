<?php

namespace App\Http\Controllers;

use App\Enums\AssessmentPhase;
use App\Enums\AssessmentStatus;
use App\Enums\InputType;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Indicator;
use App\Services\AnalyticsService;
use App\Services\AssessmentService;
use App\Services\AttendanceService;
use App\Services\NormalizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly NormalizationService $normalization,
        private readonly AttendanceService $attendance,
        private readonly AnalyticsService $analytics,
    ) {}

    public function create(Request $request, Athlete $athlete): Response|RedirectResponse
    {
        $this->authorize('create', [Assessment::class, $athlete]);

        $period = $this->normalizePeriodInput($request->input('period')) ?? now()->startOfMonth();
        $existing = Assessment::withTrashed()
            ->where('athlete_id', $athlete->id)
            ->whereDate('period', $period->toDateString())
            ->first();

        $periodNotice = null;

        if ($existing && ! $existing->trashed()) {
            if ($request->user()->can('update', $existing)) {
                return redirect()
                    ->route('assessments.edit', $existing)
                    ->with('error', 'Penilaian untuk bulan tersebut sudah ada. Silakan ubah penilaian yang ada.');
            }

            $existingLabel = $this->analytics->periodLabel($period);
            $period = $this->nextOpenPeriod($athlete, $period->copy()->addMonth());
            $existing = null;
            $periodNotice = "Penilaian {$existingLabel} sudah final dan hanya dapat diubah oleh admin. Formulir diatur ke periode {$this->analytics->periodLabel($period)}; Anda dapat memilih bulan lain yang belum memiliki penilaian.";
        }

        return Inertia::render('Assessments/Create', [
            ...$this->formProps($athlete, $period, null, $existing?->trashed() ?? false),
            'period_notice' => $periodNotice,
        ]);
    }

    private function nextOpenPeriod(Athlete $athlete, Carbon $start): Carbon
    {
        $candidate = $start->copy()->startOfMonth();

        for ($i = 0; $i < 24; $i++) {
            $exists = Assessment::query()
                ->where('athlete_id', $athlete->id)
                ->whereDate('period', $candidate->toDateString())
                ->exists();

            if (! $exists) {
                return $candidate;
            }

            $candidate->addMonth();
        }

        return $candidate;
    }

    public function store(Request $request, Athlete $athlete): RedirectResponse
    {
        $this->authorize('create', [Assessment::class, $athlete]);

        $data = $this->validatedData($request);

        $this->assessmentService->createForAthlete($athlete, $data, $request->user());

        return redirect()
            ->route('athletes.show', $athlete)
            ->with('success', $data['status'] === 'final' ? 'Penilaian berhasil difinalkan.' : 'Draf penilaian berhasil disimpan.');
    }

    public function edit(Request $request, Assessment $assessment): Response
    {
        $this->authorize('update', $assessment);

        $assessment->load(['scores.indicator', 'athlete', 'assessedBy']);
        $athlete = $assessment->athlete;
        abort_if(! $athlete, 404);
        $athlete->load('dojo');
        $period = $assessment->period->copy()->startOfMonth();

        return Inertia::render('Assessments/Edit', [
            ...$this->formProps($athlete, $period, $assessment, false),
            'assessment' => [
                'id' => $assessment->id,
                'period' => $period->toDateString(),
                'period_label' => $this->analytics->periodLabel($period),
                'phase' => $assessment->phase?->value,
                'status' => $assessment->status->value,
                'status_label' => $assessment->status->label(),
                'notes' => $assessment->notes,
                'overall_score' => $assessment->overall_score !== null ? (float) $assessment->overall_score : null,
                'is_final' => $assessment->isFinal(),
                'assessed_by' => $assessment->assessedBy?->name,
                'scores' => $assessment->scores->mapWithKeys(fn ($score) => [
                    $score->indicator_id => [
                        'raw_value' => (float) $score->raw_value,
                        'normalized_score' => (float) $score->normalized_score,
                        'norm_id' => $score->norm_id,
                    ],
                ])->all(),
                'can_edit_final' => $request->user()->isAdmin(),
            ],
        ]);
    }

    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $this->authorize('update', $assessment);

        $data = $this->validatedData($request);

        $this->assessmentService->update($assessment, $data, $request->user());

        $athleteId = $assessment->athlete_id;

        return redirect()
            ->route('athletes.show', $athleteId)
            ->with('success', $data['status'] === 'final' ? 'Penilaian final berhasil disimpan.' : 'Draf penilaian berhasil diperbarui.');
    }

    public function finalize(Request $request, Assessment $assessment): RedirectResponse
    {
        $this->authorize('update', $assessment);

        if ($assessment->isFinal()) {
            return back()->with('error', 'Penilaian ini sudah berstatus final.');
        }

        $assessment->load('scores');

        $scores = [];
        foreach ($assessment->scores as $score) {
            $indicator = Indicator::find($score->indicator_id);

            if ($indicator && $indicator->input_type !== InputType::Computed) {
                $scores[$score->indicator_id] = (float) $score->raw_value;
            }
        }

        $this->assessmentService->update($assessment, [
            'period' => $assessment->period->toDateString(),
            'phase' => $assessment->phase?->value,
            'status' => AssessmentStatus::Final->value,
            'notes' => $assessment->notes,
            'scores' => $scores,
        ], $request->user());

        return back()->with('success', 'Penilaian berhasil difinalkan.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $this->authorize('delete', $assessment);

        $athleteId = $assessment->athlete_id;
        $assessment->delete();

        return redirect()
            ->route('athletes.show', $athleteId)
            ->with('success', 'Penilaian berhasil dihapus (dapat dipulihkan dengan membuat penilaian baru pada bulan yang sama).');
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(Athlete $athlete, Carbon $period, ?Assessment $assessment, bool $willRestore): array
    {
        $indicators = $this->assessmentService->indicatorsForAthlete($athlete)->loadMissing('category');
        $existingScores = $assessment?->scores->keyBy('indicator_id') ?? collect();

        $indicatorData = $indicators->map(function (Indicator $indicator) use ($athlete, $period, $existingScores) {
            $isComputed = $indicator->input_type === InputType::Computed;
            $norm = $isComputed ? null : $this->normalization->findNorm($indicator, $athlete, $period);
            $existing = $existingScores->get($indicator->id);

            $computedValue = null;
            if ($isComputed) {
                $computedValue = $this->attendance->monthlyPercentage($athlete, $period);
            }

            return [
                'id' => $indicator->id,
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'guidance' => $indicator->guidance,
                'category' => $indicator->category?->name,
                'direction' => $indicator->direction->value,
                'direction_label' => $indicator->direction->label(),
                'input_type' => $indicator->input_type->value,
                'input_type_label' => $indicator->input_type->label(),
                'default_weight' => (float) $indicator->default_weight,
                'is_computed' => $isComputed,
                'computed_value' => $computedValue,
                'existing_raw' => $existing ? (float) $existing->raw_value : null,
                'preview_norm' => $norm ? [
                    'id' => $norm->id,
                    'worst' => (float) $norm->worst_value,
                    'best' => (float) $norm->best_value,
                    'gender' => $norm->gender,
                    'age_min' => $norm->age_min,
                    'age_max' => $norm->age_max,
                    'weight_class' => $norm->weight_class,
                ] : null,
                'has_norm' => $norm !== null,
            ];
        })->values()->all();

        return [
            'athlete' => [
                'id' => $athlete->id,
                'full_name' => $athlete->full_name,
                'age' => $athlete->ageAt($period),
                'birth_date' => $athlete->birth_date->toDateString(),
                'gender' => $athlete->gender->value,
                'gender_label' => $athlete->gender->label(),
                'weight_kg' => (float) $athlete->weight_kg,
                'belt_rank' => $athlete->belt_rank,
                'discipline' => $athlete->discipline->value,
                'discipline_label' => $athlete->discipline->label(),
                'photo_url' => $athlete->photo_url,
                'dojo_name' => $athlete->dojo?->name,
            ],
            'indicators' => $indicatorData,
            'period' => $period->toDateString(),
            'period_label' => $this->analytics->periodLabel($period),
            'phases' => collect(AssessmentPhase::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
            'statuses' => collect(AssessmentStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values()->all(),
            'will_restore' => $willRestore,
            'previous_assessment' => $this->previousAssessmentSummary($athlete, $period),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function previousAssessmentSummary(Athlete $athlete, Carbon $period): ?array
    {
        $previous = $athlete->assessments()
            ->where('status', 'final')
            ->whereDate('period', $period->copy()->subMonth()->startOfMonth()->toDateString())
            ->with('scores')
            ->first();

        if (! $previous) {
            return null;
        }

        return [
            'id' => $previous->id,
            'period_label' => $this->analytics->periodLabel($previous->period->copy()->startOfMonth()),
            'overall_score' => $previous->overall_score !== null ? (float) $previous->overall_score : null,
            'scores' => $previous->scores->mapWithKeys(fn ($s) => [$s->indicator_id => (float) $s->normalized_score])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        if (is_string($request->input('period')) && preg_match('/^\d{4}-\d{2}$/', $request->input('period'))) {
            $request->merge(['period' => $request->input('period').'-01']);
        }

        return $request->validate([
            'period' => ['required', 'date_format:Y-m-d'],
            'phase' => ['nullable', Rule::in(array_column(AssessmentPhase::cases(), 'value'))],
            'status' => ['required', Rule::in(array_column(AssessmentStatus::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:5000'],
            'scores' => ['nullable', 'array'],
            'scores.*' => ['nullable', 'numeric'],
        ], [
            'period.required' => 'Bulan penilaian wajib dipilih.',
            'period.date_format' => 'Format bulan penilaian tidak valid.',
            'status.required' => 'Status penilaian wajib dipilih.',
            'status.in' => 'Status penilaian tidak valid.',
            'scores.*.numeric' => 'Nilai indikator harus berupa angka.',
        ]);
    }

    private function normalizePeriodInput(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{4}-\d{2}$/', $value)) {
                $value .= '-01';
            }

            return Carbon::parse($value)->startOfMonth();
        } catch (\Throwable) {
            return null;
        }
    }
}
