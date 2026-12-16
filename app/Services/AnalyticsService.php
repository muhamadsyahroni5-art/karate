<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Athlete;
use Illuminate\Support\Carbon;

class AnalyticsService
{
    public function __construct(
        private readonly AssessmentService $assessments,
        private readonly AttendanceService $attendance,
        private readonly TrainingLoadService $load,
    ) {}

    public function periodLabel(Carbon $period, bool $short = false): string
    {
        return $period->copy()->locale('id')->translatedFormat($short ? 'M Y' : 'F Y');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function availablePeriods(Athlete $athlete): array
    {
        $periods = $athlete->assessments()
            ->where('status', 'final')
            ->orderByDesc('period')
            ->pluck('period')
            ->map(fn ($date) => Carbon::parse($date)->startOfMonth()->toDateString())
            ->unique()
            ->values();

        $currentMonth = now()->startOfMonth()->toDateString();

        if (! $periods->contains($currentMonth)) {
            $periods->prepend($currentMonth);
        }

        return $periods->map(fn (string $value) => [
            'value' => $value,
            'label' => $this->periodLabel(Carbon::parse($value)),
        ])->values()->all();
    }

    /**
     * Data grafik radar tiga lapisan: bulan terpilih, pembanding, dan target.
     *
     * @return array<string, mixed>
     */
    public function radarData(Athlete $athlete, ?string $period = null, ?string $comparePeriod = null): array
    {
        $periodDate = $this->normalizePeriod($period);
        $compareFallback = $periodDate->copy()->subMonth()->startOfMonth();
        $compareDate = $comparePeriod
            ? $this->normalizePeriod($comparePeriod, $compareFallback)
            : $compareFallback;

        $profile = $this->assessments->profileForAthlete($athlete);
        $indicators = $this->assessments->indicatorsForAthlete($athlete)->loadMissing('category');
        $axesMeta = $profile?->axes->keyBy('indicator_id') ?? collect();

        $current = $this->finalAssessment($athlete, $periodDate);
        $compare = $this->finalAssessment($athlete, $compareDate);

        $currentScores = $current?->scores->keyBy('indicator_id') ?? collect();
        $compareScores = $compare?->scores->keyBy('indicator_id') ?? collect();

        $targets = $athlete->targets()
            ->whereIn('indicator_id', $indicators->pluck('id'))
            ->whereDate('valid_from', '<=', $periodDate->toDateString())
            ->where(function ($query) use ($periodDate): void {
                $query->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $periodDate->toDateString());
            })
            ->orderByDesc('valid_from')
            ->get()
            ->unique('indicator_id')
            ->keyBy('indicator_id');

        $categoryAverages = $this->categoryAverages($athlete, $periodDate, $indicators->pluck('id')->all());

        $axes = [];

        foreach ($indicators as $indicator) {
            /** @var AssessmentScore|null $currentScore */
            $currentScore = $currentScores->get($indicator->id);
            /** @var AssessmentScore|null $compareScore */
            $compareScore = $compareScores->get($indicator->id);
            $target = $targets->get($indicator->id);
            $axisMeta = $axesMeta->get($indicator->id);

            $currentValue = $currentScore ? (float) $currentScore->normalized_score : null;
            $compareValue = $compareScore ? (float) $compareScore->normalized_score : null;

            $axes[] = [
                'indicator_id' => $indicator->id,
                'code' => $indicator->code,
                'label' => $axisMeta?->axis_label ?: $indicator->name,
                'name' => $indicator->name,
                'category' => $indicator->category?->name,
                'unit' => $indicator->unit,
                'guidance' => $indicator->guidance,
                'input_type' => $indicator->input_type->value,
                'input_type_label' => $indicator->input_type->label(),
                'direction' => $indicator->direction->value,
                'weight' => (float) $indicator->default_weight,
                'current_raw' => $currentScore ? (float) $currentScore->raw_value : null,
                'current_score' => $currentValue,
                'compare_raw' => $compareScore ? (float) $compareScore->raw_value : null,
                'compare_score' => $compareValue,
                'target_score' => $target ? (float) $target->target_score : null,
                'category_average' => $categoryAverages[$indicator->id] ?? null,
                'delta' => $currentValue !== null && $compareValue !== null
                    ? round($currentValue - $compareValue, 2)
                    : null,
            ];
        }

        $rising = collect($axes)
            ->filter(fn (array $axis) => $axis['delta'] !== null && $axis['delta'] > 0)
            ->sortByDesc('delta')
            ->first();

        $falling = collect($axes)
            ->filter(fn (array $axis) => $axis['delta'] !== null && $axis['delta'] < 0)
            ->sortBy('delta')
            ->first();

        $currentOverall = $current?->overall_score !== null ? (float) $current->overall_score : null;
        $compareOverall = $compare?->overall_score !== null ? (float) $compare->overall_score : null;

        return [
            'period' => [
                'value' => $periodDate->toDateString(),
                'label' => $this->periodLabel($periodDate),
            ],
            'compare_period' => [
                'value' => $compareDate->toDateString(),
                'label' => $this->periodLabel($compareDate),
            ],
            'available_periods' => $this->availablePeriods($athlete),
            'profile' => $profile ? [
                'id' => $profile->id,
                'name' => $profile->name,
                'discipline' => $profile->discipline->label(),
            ] : null,
            'axes' => $axes,
            'series' => [
                'current' => array_map(fn (array $axis) => $axis['current_score'], $axes),
                'compare' => array_map(fn (array $axis) => $axis['compare_score'], $axes),
                'target' => array_map(fn (array $axis) => $axis['target_score'], $axes),
                'category_average' => array_map(fn (array $axis) => $axis['category_average'], $axes),
            ],
            'labels' => array_map(fn (array $axis) => $axis['label'], $axes),
            'summary' => [
                'current_overall' => $currentOverall,
                'compare_overall' => $compareOverall,
                'overall_delta' => $currentOverall !== null && $compareOverall !== null
                    ? round($currentOverall - $compareOverall, 2)
                    : null,
                'current_assessment_id' => $current?->id,
                'compare_assessment_id' => $compare?->id,
                'has_current' => $current !== null,
                'has_compare' => $compare !== null,
                'rising_indicator' => $rising ? [
                    'indicator_id' => $rising['indicator_id'],
                    'name' => $rising['name'],
                    'delta' => $rising['delta'],
                ] : null,
                'falling_indicator' => $falling ? [
                    'indicator_id' => $falling['indicator_id'],
                    'name' => $falling['name'],
                    'delta' => $falling['delta'],
                ] : null,
            ],
        ];
    }

    /**
     * Tren skor per indikator dan skor total untuk 6-12 bulan terakhir.
     *
     * @return array<string, mixed>
     */
    public function trendData(Athlete $athlete, int $months = 12, ?Carbon $endPeriod = null): array
    {
        $months = max(1, min(24, $months));
        $latestPeriod = $athlete->assessments()
            ->where('status', 'final')
            ->max('period');
        $end = $endPeriod
            ? $endPeriod->copy()->startOfMonth()
            : ($latestPeriod ? Carbon::parse($latestPeriod)->startOfMonth() : now()->startOfMonth());

        $periods = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = $end->copy()->subMonths($i)->startOfMonth();
            $periods[$date->toDateString()] = [
                'value' => $date->toDateString(),
                'label' => $this->periodLabel($date, true),
            ];
        }

        $start = array_key_first($periods);
        $endDate = $end->copy()->endOfMonth()->toDateString();

        $finals = $athlete->assessments()
            ->where('status', 'final')
            ->whereBetween('period', [$start, $endDate])
            ->with('scores')
            ->orderBy('period')
            ->get()
            ->keyBy(fn (Assessment $assessment) => $assessment->period->copy()->startOfMonth()->toDateString());

        $indicators = $this->assessments->indicatorsForAthlete($athlete)->loadMissing('category');

        $overall = [];
        foreach (array_keys($periods) as $periodKey) {
            $assessment = $finals->get($periodKey);
            $overall[] = $assessment?->overall_score !== null ? (float) $assessment->overall_score : null;
        }

        $indicatorSeries = [];
        foreach ($indicators as $indicator) {
            $values = [];
            foreach (array_keys($periods) as $periodKey) {
                $assessment = $finals->get($periodKey);
                $score = $assessment?->scores->firstWhere('indicator_id', $indicator->id);
                $values[] = $score ? (float) $score->normalized_score : null;
            }

            $indicatorSeries[] = [
                'indicator_id' => $indicator->id,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'category' => $indicator->category?->name,
                'values' => $values,
            ];
        }

        $events = $athlete->events()
            ->whereBetween('start_date', [$start, $endDate])
            ->orderBy('start_date')
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'type' => $event->type->value,
                'type_label' => $event->type->label(),
                'title' => $event->title,
                'start_date' => $event->start_date->toDateString(),
                'period' => $event->start_date->copy()->startOfMonth()->toDateString(),
                'end_date' => $event->end_date?->toDateString(),
                'result' => $event->result,
                'notes' => $event->notes,
            ])
            ->values()
            ->all();

        return [
            'periods' => array_values($periods),
            'overall' => $overall,
            'indicators' => $indicatorSeries,
            'events' => $events,
        ];
    }

    /**
     * Data latihan: beban mingguan, kehadiran bulanan, sesi terbaru, wellness.
     *
     * @return array<string, mixed>
     */
    public function trainingData(Athlete $athlete): array
    {
        $weeklyLoads = $this->load->weeklyLoads($athlete, 12);
        $loadWarning = $this->load->checkLoadSpike($athlete);
        $loadMetrics = $this->load->loadMetrics($athlete);
        $loadSeries = $this->load->loadSeries($athlete, 90);
        $wellnessTrend = $this->wellnessTrend($athlete, 30);

        $attendance = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $summary = $this->attendance->monthlySummary($athlete, $month);
            $attendance[] = [
                'period' => $month->toDateString(),
                'label' => $this->periodLabel($month, true),
                ...$summary,
            ];
        }

        $sessions = $athlete->attendances()
            ->with('session')
            ->whereHas('session')
            ->get()
            ->sortByDesc(fn ($attendanceRow) => $attendanceRow->session->session_date->toDateString())
            ->take(30)
            ->map(fn ($row) => [
                'id' => $row->id,
                'session_id' => $row->training_session_id,
                'date' => $row->session->session_date->toDateString(),
                'date_label' => $row->session->session_date->copy()->locale('id')->translatedFormat('d M Y'),
                'start_time_label' => $row->session->startTimeLabel(),
                'session_type' => $row->session->session_type,
                'duration_min' => $row->session->duration_min,
                'status' => $row->status->value,
                'status_label' => $row->status->label(),
                'rpe' => $row->rpe,
                'rpe_source' => $row->rpe_source?->value,
                'rpe_source_label' => $row->rpe_source?->label(),
                'rpe_reported_at_label' => $row->rpe_reported_at?->copy()->locale('id')->translatedFormat('d M Y H:i'),
                'srpe_load' => $row->srpe_load,
                'can_report_rpe' => $row->status === AttendanceStatus::Present && $row->session->isRpeWindowOpen(),
                'rpe_window_opens_at_label' => $row->session->rpeWindow()['opens_at']->copy()->locale('id')->translatedFormat('d M Y H:i'),
                'rpe_window_closes_at_label' => $row->session->rpeWindow()['closes_at']->copy()->locale('id')->translatedFormat('d M Y H:i'),
            ])
            ->values()
            ->all();

        $wellness = $athlete->wellnessLogs()
            ->orderByDesc('log_date')
            ->limit(14)
            ->get()
            ->map(fn ($log) => [
                'id' => $log->id,
                'log_date' => $log->log_date->toDateString(),
                'date_label' => $log->log_date->copy()->locale('id')->translatedFormat('d M Y'),
                'sleep_hours' => $log->sleep_hours !== null ? (float) $log->sleep_hours : null,
                'sleep_quality' => $log->sleep_quality,
                'fatigue' => $log->fatigue,
                'notes' => $log->notes,
            ])
            ->values()
            ->all();

        return [
            'weekly_loads' => $weeklyLoads,
            'load_warning' => $loadWarning,
            'load_metrics' => $loadMetrics,
            'load_series' => $loadSeries,
            'wellness_trend' => $wellnessTrend,
            'rpe_pending_count' => collect($sessions)
                ->filter(fn (array $session) => $session['can_report_rpe'] && $session['rpe'] === null)
                ->count(),
            'attendance' => $attendance,
            'sessions' => $sessions,
            'wellness' => $wellness,
        ];
    }

    /**
     * Tren 30 hari beban harian dan wellness untuk grafik gabungan.
     *
     * @return list<array{date: string, label: string, load: int, sleep_hours: float|null, sleep_quality: int|null, fatigue: int|null}>
     */
    private function wellnessTrend(Athlete $athlete, int $days = 30): array
    {
        $anchor = now()->startOfDay();
        $start = $anchor->copy()->subDays($days - 1);

        $loadRows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [$start->toDateString(), $anchor->toDateString()])
            ->where('session_attendances.status', 'present')
            ->whereNotNull('session_attendances.srpe_load')
            ->get([
                'training_sessions.session_date',
                'session_attendances.srpe_load',
            ]);

        $loadsByDay = [];

        foreach ($loadRows as $row) {
            $day = Carbon::parse($row->session_date)->toDateString();
            $loadsByDay[$day] = ($loadsByDay[$day] ?? 0) + (int) $row->srpe_load;
        }

        $wellnessByDay = $athlete->wellnessLogs()
            ->whereBetween('log_date', [$start->toDateString(), $anchor->toDateString()])
            ->get()
            ->keyBy(fn ($log) => $log->log_date->toDateString());

        $series = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $log = $wellnessByDay->get($key);

            $series[] = [
                'date' => $key,
                'label' => $day->copy()->locale('id')->translatedFormat('d M'),
                'load' => $loadsByDay[$key] ?? 0,
                'sleep_hours' => $log?->sleep_hours !== null ? (float) $log->sleep_hours : null,
                'sleep_quality' => $log?->sleep_quality,
                'fatigue' => $log?->fatigue,
            ];
        }

        return $series;
    }

    /**
     * Rata-rata skor indikator atlet lain pada kategori usia & jenis kelamin
     * yang sama di dojo yang sama.
     *
     * @param  list<int>  $indicatorIds
     * @return array<int, float|null>
     */
    public function categoryAverages(Athlete $athlete, Carbon $period, array $indicatorIds): array
    {
        if ($indicatorIds === []) {
            return [];
        }

        $age = $athlete->ageAt($period);
        $group = collect(config('karate.age_groups'))->first(
            fn (array $g) => $age >= $g['min'] && $age <= $g['max']
        ) ?? ['min' => 0, 'max' => 99];

        $peerIds = Athlete::query()
            ->where('dojo_id', $athlete->dojo_id)
            ->where('gender', $athlete->gender->value)
            ->whereKeyNot($athlete->id)
            ->get(['id', 'birth_date'])
            ->filter(function (Athlete $peer) use ($group, $period, $age): bool {
                $peerAge = $peer->ageAt($period);

                return $peerAge >= $group['min'] && $peerAge <= $group['max'] && abs($peerAge - $age) <= 5;
            })
            ->pluck('id')
            ->all();

        if ($peerIds === []) {
            return [];
        }

        $rows = AssessmentScore::query()
            ->whereIn('indicator_id', $indicatorIds)
            ->whereHas('assessment', function ($query) use ($peerIds, $period): void {
                $query->whereIn('athlete_id', $peerIds)
                    ->where('status', 'final')
                    ->whereDate('period', $period->toDateString());
            })
            ->selectRaw('indicator_id, AVG(normalized_score) as average_score')
            ->groupBy('indicator_id')
            ->pluck('average_score', 'indicator_id');

        return collect($indicatorIds)
            ->mapWithKeys(fn (int $id) => [$id => isset($rows[$id]) ? round((float) $rows[$id], 2) : null])
            ->all();
    }

    private function finalAssessment(Athlete $athlete, Carbon $period): ?Assessment
    {
        return $athlete->assessments()
            ->where('status', 'final')
            ->whereDate('period', $period->toDateString())
            ->with('scores')
            ->first();
    }

    private function normalizePeriod(?string $period, ?Carbon $fallback = null): Carbon
    {
        $fallbackDate = ($fallback ?? now()->startOfMonth())->copy()->startOfMonth();

        if (! $period || ! preg_match('/^(\d{4})-(0[1-9]|1[0-2])(?:-(\d{1,2}))?$/', trim($period), $matches)) {
            return $fallbackDate;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = isset($matches[3]) ? (int) $matches[3] : 1;

        if (! checkdate($month, $day, $year)) {
            return $fallbackDate;
        }

        return Carbon::create($year, $month, 1, 0, 0, 0)->startOfMonth();
    }
}
