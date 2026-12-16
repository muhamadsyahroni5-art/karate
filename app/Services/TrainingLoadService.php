<?php

namespace App\Services;

use App\Models\Athlete;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TrainingLoadService
{
    public function srpe(int $durationMin, int $rpe): int
    {
        return $durationMin * $rpe;
    }

    /**
     * Beban latihan (sRPE) per minggu kalender (Senin-Minggu), termasuk
     * cakupan RPE agar minggu dengan data tidak lengkap bisa ditandai.
     *
     * @return list<array{week_start: string, week_end: string, label: string, load: int, sessions: int, missing_rpe: int, rpe_coverage_percent: float}>
     */
    public function weeklyLoads(Athlete $athlete, int $weeks = 12, ?CarbonInterface $endDate = null): array
    {
        $anchor = Carbon::parse($endDate ?? now());
        $currentWeekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        $firstWeekStart = $currentWeekStart->copy()->subWeeks($weeks - 1);
        $lastWeekEnd = $currentWeekStart->copy()->addDays(6);

        $rows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [
                $firstWeekStart->toDateString(),
                $lastWeekEnd->toDateString(),
            ])
            ->where('session_attendances.status', 'present')
            ->get([
                'training_sessions.session_date',
                'session_attendances.rpe',
                'session_attendances.srpe_load',
            ]);

        $buckets = [];

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = $currentWeekStart->copy()->subWeeks($i);
            $key = $weekStart->toDateString();
            $buckets[$key] = [
                'week_start' => $key,
                'week_end' => $weekStart->copy()->addDays(6)->toDateString(),
                'label' => $weekStart->copy()->locale('id')->translatedFormat('d M'),
                'load' => 0,
                'sessions' => 0,
                'missing_rpe' => 0,
                'rpe_coverage_percent' => 0.0,
            ];
        }

        foreach ($rows as $row) {
            $weekStart = Carbon::parse($row->session_date)->startOfWeek(Carbon::MONDAY)->toDateString();

            if (! isset($buckets[$weekStart])) {
                continue;
            }

            $buckets[$weekStart]['sessions']++;

            if ($row->srpe_load === null) {
                $buckets[$weekStart]['missing_rpe']++;

                continue;
            }

            $buckets[$weekStart]['load'] += (int) $row->srpe_load;
        }

        foreach ($buckets as $key => $bucket) {
            $sessionsWithRpe = $bucket['sessions'] - $bucket['missing_rpe'];

            $buckets[$key]['rpe_coverage_percent'] = $bucket['sessions'] > 0
                ? round(($sessionsWithRpe / $bucket['sessions']) * 100, 1)
                : 0.0;
        }

        return array_values($buckets);
    }

    /**
     * Total beban pada rentang tanggal (inklusif).
     */
    public function loadBetween(Athlete $athlete, CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [$start->toDateString(), $end->toDateString()])
            ->where('session_attendances.status', 'present')
            ->sum('session_attendances.srpe_load');
    }

    /**
     * Metrik beban ACWR uncoupled: beban 7 hari terakhir dibanding rata-rata
     * mingguan 28 hari sebelumnya (hari ke-8 sampai ke-35), termasuk monotony
     * dan strain dari distribusi beban harian 7 hari terakhir.
     *
     * @return array<string, mixed>
     */
    public function loadMetrics(Athlete $athlete, ?CarbonInterface $date = null): array
    {
        $anchor = Carbon::parse($date ?? now())->startOfDay();
        $acuteStart = $anchor->copy()->subDays(6);
        $chronicStart = $anchor->copy()->subDays(34);
        $chronicEnd = $anchor->copy()->subDays(7);

        $rows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [
                $chronicStart->toDateString(),
                $anchor->toDateString(),
            ])
            ->where('session_attendances.status', 'present')
            ->get([
                'training_sessions.session_date',
                'session_attendances.rpe',
                'session_attendances.srpe_load',
            ]);

        $coverageStart = $anchor->copy()->subDays(27);
        $coverageRows = $rows->filter(
            fn ($row) => Carbon::parse($row->session_date)->betweenIncluded($coverageStart, $anchor)
        );

        $presentSessions = $coverageRows->count();
        $sessionsWithRpe = $coverageRows->filter(fn ($row) => $row->srpe_load !== null)->count();
        $missingRpeSessions = max(0, $presentSessions - $sessionsWithRpe);

        $loadedRows = $rows->filter(fn ($row) => $row->srpe_load !== null);

        $acuteRows = $loadedRows->filter(
            fn ($row) => Carbon::parse($row->session_date)->betweenIncluded($acuteStart, $anchor)
        );

        $chronicRows = $loadedRows->filter(
            fn ($row) => Carbon::parse($row->session_date)->betweenIncluded($chronicStart, $chronicEnd)
        );

        $acuteLoad = (int) $acuteRows->sum('srpe_load');
        $chronicLoad = (int) $chronicRows->sum('srpe_load');
        $chronicWeeklyLoad = round($chronicLoad / 4, 2);

        $dailyLoads = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $anchor->copy()->subDays($i)->toDateString();
            $dailyLoads[$day] = [
                'date' => $day,
                'label' => $anchor->copy()->subDays($i)->locale('id')->translatedFormat('D'),
                'load' => 0,
                'sessions' => 0,
            ];
        }

        foreach ($acuteRows as $row) {
            $day = Carbon::parse($row->session_date)->toDateString();

            if (! isset($dailyLoads[$day])) {
                continue;
            }

            $dailyLoads[$day]['load'] += (int) $row->srpe_load;
            $dailyLoads[$day]['sessions']++;
        }

        $dailyValues = array_map(fn (array $day) => $day['load'], array_values($dailyLoads));
        $dailyMean = array_sum($dailyValues) / 7;
        $monotony = null;
        $strain = null;

        if ($dailyMean > 0) {
            $variance = array_sum(array_map(fn (int $load) => ($load - $dailyMean) ** 2, $dailyValues)) / 7;
            $standardDeviation = sqrt($variance);

            if ($standardDeviation > 0) {
                $monotony = round($dailyMean / $standardDeviation, 2);
                $strain = round(array_sum($dailyValues) * $monotony, 1);
            }
        }

        return [
            'window_start' => $chronicStart->toDateString(),
            'window_end' => $anchor->toDateString(),
            'acute_start' => $acuteStart->toDateString(),
            'chronic_start' => $chronicStart->toDateString(),
            'chronic_end' => $chronicEnd->toDateString(),
            'acute_load' => $acuteLoad,
            'chronic_load' => $chronicLoad,
            'chronic_weekly_load' => $chronicWeeklyLoad,
            'ratio' => $chronicWeeklyLoad > 0 ? round($acuteLoad / $chronicWeeklyLoad, 2) : null,
            'monotony' => $monotony,
            'strain' => $strain,
            'daily_loads' => array_values($dailyLoads),
            'present_sessions' => $presentSessions,
            'sessions_with_rpe' => $sessionsWithRpe,
            'missing_rpe_sessions' => $missingRpeSessions,
            'rpe_coverage_percent' => $presentSessions > 0
                ? round(($sessionsWithRpe / $presentSessions) * 100, 1)
                : 0.0,
        ];
    }

    /**
     * Serial ACWR harian untuk grafik: beban 7 hari terakhir dibanding
     * rata-rata mingguan 28 hari sebelumnya (hari ke-8 sampai ke-35).
     *
     * @return list<array{date: string, label: string, acute_load: int, chronic_weekly_load: float, ratio: float|null}>
     */
    public function loadSeries(Athlete $athlete, int $days = 90, ?CarbonInterface $endDate = null): array
    {
        $days = max(7, min(180, $days));
        $anchor = Carbon::parse($endDate ?? now())->startOfDay();
        $start = $anchor->copy()->subDays($days - 1);

        $rows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [
                $anchor->copy()->subDays($days + 33)->toDateString(),
                $anchor->toDateString(),
            ])
            ->where('session_attendances.status', 'present')
            ->whereNotNull('session_attendances.srpe_load')
            ->get([
                'training_sessions.session_date',
                'session_attendances.srpe_load',
            ]);

        $loadsByDay = [];

        foreach ($rows as $row) {
            $day = Carbon::parse($row->session_date)->toDateString();
            $loadsByDay[$day] = ($loadsByDay[$day] ?? 0) + (int) $row->srpe_load;
        }

        $series = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);

            $acuteLoad = 0;
            for ($offset = 0; $offset < 7; $offset++) {
                $acuteLoad += $loadsByDay[$day->copy()->subDays($offset)->toDateString()] ?? 0;
            }

            $chronicLoad = 0;
            for ($offset = 7; $offset < 35; $offset++) {
                $chronicLoad += $loadsByDay[$day->copy()->subDays($offset)->toDateString()] ?? 0;
            }

            $chronicWeeklyLoad = round($chronicLoad / 4, 2);

            $series[] = [
                'date' => $day->toDateString(),
                'label' => $day->copy()->locale('id')->translatedFormat('d M'),
                'acute_load' => $acuteLoad,
                'chronic_weekly_load' => $chronicWeeklyLoad,
                'ratio' => $chronicWeeklyLoad > 0 ? round($acuteLoad / $chronicWeeklyLoad, 2) : null,
            ];
        }

        return $series;
    }

    /**
     * Ambang lonjakan individual: override atlet, lalu variasi historis,
     * lalu default aplikasi.
     *
     * @return array{value: float, source: string}
     */
    public function thresholdFor(Athlete $athlete, ?CarbonInterface $date = null): array
    {
        $default = (float) config('karate.alert_load_spike_threshold', 0.30);
        $override = $athlete->load_spike_threshold;

        if ($override !== null && (float) $override > 0) {
            return [
                'value' => round((float) $override, 3),
                'source' => 'athlete',
            ];
        }

        $anchor = Carbon::parse($date ?? now())->startOfDay();
        $historyStart = $anchor->copy()->subDays(7 * 12);
        $historyEnd = $anchor->copy()->subDay();

        /** @var Collection<int, object> $rows */
        $rows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [
                $historyStart->toDateString(),
                $historyEnd->toDateString(),
            ])
            ->where('session_attendances.status', 'present')
            ->whereNotNull('session_attendances.srpe_load')
            ->get([
                'training_sessions.session_date',
                'session_attendances.srpe_load',
            ]);

        $weeklyTotals = [];

        for ($i = 1; $i <= 12; $i++) {
            $weekEnd = $anchor->copy()->subDays(7 * $i);
            $weekStart = $weekEnd->copy()->subDays(6);

            $weeklyTotals[] = (float) $rows
                ->filter(fn ($row) => Carbon::parse($row->session_date)->betweenIncluded($weekStart, $weekEnd))
                ->sum('srpe_load');
        }

        $weeksWithLoad = collect($weeklyTotals)->filter(fn (float $load) => $load > 0)->count();

        if ($weeksWithLoad < 8) {
            return ['value' => $default, 'source' => 'default'];
        }

        $changes = [];

        for ($i = 1; $i < count($weeklyTotals); $i++) {
            $previous = $weeklyTotals[$i - 1];
            $current = $weeklyTotals[$i];

            if ($previous > 0 && $current > 0) {
                $changes[] = abs($current - $previous) / $previous;
            }
        }

        if (count($changes) < 4) {
            return ['value' => $default, 'source' => 'default'];
        }

        sort($changes);
        $index = (int) floor((count($changes) - 1) * 0.75);
        $personalThreshold = max($default, min(0.60, round($changes[$index], 3)));

        return [
            'value' => $personalThreshold,
            'source' => 'history',
        ];
    }

    public function minimumLoadFor(Athlete $athlete): float
    {
        return $athlete->load_spike_min_load !== null
            ? (float) $athlete->load_spike_min_load
            : (float) config('karate.alert_load_spike_min_load', 1800);
    }

    /**
     * Periksa lonjakan beban dengan ACWR rolling 7 hari vs 28 hari.
     * Bila baseline belum ada, beban baru dipicu saat melewati ambang absolut.
     *
     * @return array<string, mixed>|null
     */
    public function checkLoadSpike(Athlete $athlete, ?CarbonInterface $date = null, ?float $threshold = null): ?array
    {
        $anchor = Carbon::parse($date ?? now())->startOfDay();
        $metrics = $this->loadMetrics($athlete, $anchor);
        $currentLoad = (int) $metrics['acute_load'];

        if ($currentLoad <= 0) {
            return null;
        }

        $thresholdConfig = $threshold !== null
            ? ['value' => $threshold, 'source' => 'custom']
            : $this->thresholdFor($athlete, $anchor);

        $minimumNewLoad = $this->minimumLoadFor($athlete);
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $windowStart = $anchor->copy()->subDays(6);

        $base = [
            'week_start' => $weekStart->toDateString(),
            'window_start' => $windowStart->toDateString(),
            'window_end' => $anchor->toDateString(),
            'chronic_start' => $metrics['chronic_start'],
            'chronic_end' => $metrics['chronic_end'],
            'current_load' => $currentLoad,
            'chronic_load' => $metrics['chronic_load'],
            'threshold' => $thresholdConfig['value'],
            'threshold_percent' => round($thresholdConfig['value'] * 100, 1),
            'threshold_source' => $thresholdConfig['source'],
            'monotony' => $metrics['monotony'],
            'strain' => $metrics['strain'],
            'present_sessions' => $metrics['present_sessions'],
            'sessions_with_rpe' => $metrics['sessions_with_rpe'],
            'missing_rpe_sessions' => $metrics['missing_rpe_sessions'],
            'rpe_coverage_percent' => $metrics['rpe_coverage_percent'],
        ];

        if ($metrics['chronic_weekly_load'] <= 0) {
            if ($currentLoad < $minimumNewLoad) {
                return null;
            }

            return [
                ...$base,
                'average_load' => 0.0,
                'increase_percent' => null,
                'ratio' => null,
                'baseline_missing' => true,
                'minimum_load' => $minimumNewLoad,
            ];
        }

        $ratio = $currentLoad / $metrics['chronic_weekly_load'];

        if ($ratio <= 1 + $thresholdConfig['value']) {
            return null;
        }

        return [
            ...$base,
            'average_load' => $metrics['chronic_weekly_load'],
            'increase_percent' => round(($ratio - 1) * 100, 1),
            'ratio' => round($ratio, 2),
            'baseline_missing' => false,
        ];
    }
}
