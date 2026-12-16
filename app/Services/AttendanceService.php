<?php

namespace App\Services;

use App\Models\Athlete;
use App\Models\TrainingSession;
use Carbon\CarbonInterface;

class AttendanceService
{
    /**
     * Persentase kehadiran atlet pada bulan tertentu:
     * jumlah sesi berstatus present dibagi total sesi yang tercatat untuk atlet.
     */
    public function monthlyPercentage(Athlete $athlete, CarbonInterface $period): float
    {
        $summary = $this->monthlySummary($athlete, $period);

        return $summary['total'] > 0
            ? round(($summary['present'] / $summary['total']) * 100, 2)
            : 0.0;
    }

    /**
     * @return array{total: int, present: int, absent: int, excused: int, injured: int, percentage: float}
     */
    public function monthlySummary(Athlete $athlete, CarbonInterface $period): array
    {
        $start = $period->copy()->startOfMonth()->toDateString();
        $end = $period->copy()->endOfMonth()->toDateString();

        $attendanceRows = $athlete->attendances()
            ->join('training_sessions', 'training_sessions.id', '=', 'session_attendances.training_session_id')
            ->whereBetween('training_sessions.session_date', [$start, $end])
            ->get(['session_attendances.training_session_id', 'session_attendances.status']);

        $recordedSessionIds = $attendanceRows
            ->pluck('training_session_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $scheduledQuery = TrainingSession::query()
            ->where('dojo_id', $athlete->dojo_id)
            ->whereBetween('session_date', [$start, $end]);

        if ($athlete->coach_id !== null) {
            $scheduledQuery->where(function ($query) use ($athlete, $recordedSessionIds): void {
                $query->where('coach_id', $athlete->coach_id);

                if ($recordedSessionIds->isNotEmpty()) {
                    $query->orWhereIn('id', $recordedSessionIds->all());
                }
            });
        } else {
            $scheduledQuery->whereIn('id', $recordedSessionIds->all() ?: [0]);
        }

        $scheduledSessionIds = $scheduledQuery
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $total = $scheduledSessionIds->merge($recordedSessionIds)->unique()->count();

        $normalized = $attendanceRows
            ->pluck('status')
            ->map(fn ($status) => $status instanceof \BackedEnum ? $status->value : $status);

        $counts = [
            'present' => $normalized->filter(fn ($status) => $status === 'present')->count(),
            'absent' => $normalized->filter(fn ($status) => $status === 'absent')->count(),
            'excused' => $normalized->filter(fn ($status) => $status === 'excused')->count(),
            'injured' => $normalized->filter(fn ($status) => $status === 'injured')->count(),
        ];

        return [
            'total' => $total,
            ...$counts,
            'percentage' => $total > 0 ? round(($counts['present'] / $total) * 100, 2) : 0.0,
        ];
    }
}
