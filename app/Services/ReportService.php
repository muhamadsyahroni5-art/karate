<?php

namespace App\Services;

use App\Models\Athlete;
use App\Models\MonthlyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly AttendanceService $attendance,
        private readonly TrainingLoadService $load,
    ) {}

    public function generate(Athlete $athlete, string $period): MonthlyReport
    {
        $periodDate = Carbon::parse($period)->startOfMonth();
        $periodKey = $periodDate->toDateString();

        $radar = $this->analytics->radarData(
            $athlete,
            $periodKey,
            $periodDate->copy()->subMonth()->toDateString(),
        );

        $trend = $this->analytics->trendData($athlete, 12, $periodDate);
        $attendance = $this->attendance->monthlySummary($athlete, $periodDate);
        $weeklyLoads = $this->load->weeklyLoads($athlete, 8, $periodDate->copy()->endOfMonth());
        $assessment = $athlete->assessments()
            ->where('status', 'final')
            ->whereDate('period', $periodKey)
            ->with('scores')
            ->first();

        $sixMonthsBefore = $periodDate->copy()->subMonths(5)->startOfMonth()->toDateString();
        $periodEnd = $periodDate->copy()->endOfMonth()->toDateString();

        $events = $athlete->events()
            ->whereBetween('start_date', [$sixMonthsBefore, $periodEnd])
            ->orderBy('start_date')
            ->get();

        $sharedNotes = $athlete->coachNotes()
            ->where('is_shared', true)
            ->whereBetween('created_at', [$periodDate->copy()->startOfMonth(), $periodDate->copy()->endOfMonth()])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $radarSvg = $this->radarSvg($radar['labels'], [
            ['name' => 'Bulan ini', 'values' => $radar['series']['current'], 'color' => '#0f766e', 'fill' => true],
            ['name' => 'Bulan lalu', 'values' => $radar['series']['compare'], 'color' => '#64748b', 'dash' => true],
            ['name' => 'Target', 'values' => $radar['series']['target'], 'color' => '#d97706', 'dash' => true],
        ]);

        $trendSvg = $this->trendSvg(
            array_map(fn ($p) => $p['label'], $trend['periods']),
            $trend['overall'],
            $trend['events'],
            $trend['periods'],
        );

        $data = [
            'athlete' => $athlete->load(['dojo', 'coach']),
            'periodLabel' => $this->analytics->periodLabel($periodDate),
            'generatedAt' => now(),
            'radar' => $radar,
            'trend' => $trend,
            'attendance' => $attendance,
            'weeklyLoads' => $weeklyLoads,
            'events' => $events,
            'sharedNotes' => $sharedNotes,
            'assessment' => $assessment,
            'radarImage' => 'data:image/svg+xml;base64,'.base64_encode($radarSvg),
            'trendImage' => 'data:image/svg+xml;base64,'.base64_encode($trendSvg),
            'hasCurrentAssessment' => $radar['summary']['has_current'],
        ];

        $pdf = Pdf::loadView('reports.monthly', $data)
            ->setPaper('a4')
            ->setOption(['isRemoteEnabled' => true]);

        $path = "reports/{$athlete->id}/laporan-{$periodDate->format('Y-m')}.pdf";

        Storage::disk('local')->put($path, $pdf->output());

        $report = MonthlyReport::query()
            ->where('athlete_id', $athlete->id)
            ->whereDate('period', $periodKey)
            ->first();

        if ($report) {
            $report->update([
                'period' => $periodKey,
                'file_path' => $path,
                'generated_at' => now(),
            ]);

            return $report;
        }

        return MonthlyReport::create([
            'athlete_id' => $athlete->id,
            'period' => $periodKey,
            'file_path' => $path,
            'generated_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{name: string, values: list<float|int|null>, color: string, fill?: bool, dash?: bool}>  $series
     */
    public function radarSvg(array $labels, array $series, int $size = 360): string
    {
        $count = count($labels);
        $cx = $size / 2;
        $cy = $size / 2 + 6;
        $radius = $size * 0.31;

        $parts = [];
        $parts[] = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d">', $size);
        $parts[] = sprintf('<rect width="%d" height="%d" fill="#ffffff"/>', $size, $size);

        if ($count < 3) {
            $parts[] = '<text x="50%" y="50%" text-anchor="middle" fill="#94a3b8" font-size="12" font-family="DejaVu Sans, sans-serif">Data indikator belum cukup</text></svg>';

            return implode('', $parts);
        }

        $angleFor = fn (int $i): float => -M_PI / 2 + (2 * M_PI * $i / $count);

        foreach ([0.25, 0.5, 0.75, 1.0] as $level) {
            $points = [];
            for ($i = 0; $i < $count; $i++) {
                $angle = $angleFor($i);
                $points[] = sprintf(
                    '%.1f,%.1f',
                    $cx + cos($angle) * $radius * $level,
                    $cy + sin($angle) * $radius * $level,
                );
            }
            $parts[] = sprintf(
                '<polygon points="%s" fill="none" stroke="#e2e8f0" stroke-width="1"/>',
                implode(' ', $points),
            );
        }

        for ($i = 0; $i < $count; $i++) {
            $angle = $angleFor($i);
            $ex = $cx + cos($angle) * $radius;
            $ey = $cy + sin($angle) * $radius;
            $parts[] = sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#cbd5e1" stroke-width="1"/>', $cx, $cy, $ex, $ey);

            $lx = $cx + cos($angle) * ($radius + 18);
            $ly = $cy + sin($angle) * ($radius + 18);
            $anchor = 'middle';
            if (cos($angle) > 0.25) {
                $anchor = 'start';
            } elseif (cos($angle) < -0.25) {
                $anchor = 'end';
            }
            $label = htmlspecialchars(mb_strimwidth($labels[$i], 0, 22, '…'), ENT_QUOTES, 'UTF-8');
            $parts[] = sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="%s" dominant-baseline="middle" font-size="9.5" fill="#334155" font-family="DejaVu Sans, sans-serif">%s</text>',
                $lx,
                $ly,
                $anchor,
                $label,
            );
        }

        foreach ($series as $layer) {
            $points = [];
            $values = $layer['values'];
            for ($i = 0; $i < $count; $i++) {
                $rawValue = $values[$i] ?? null;

                if ($rawValue === null || $rawValue === '') {
                    continue;
                }

                $value = max(0, min(100, (float) $rawValue));
                $angle = $angleFor($i);
                $r = $radius * ($value / 100);
                $points[] = sprintf('%.1f,%.1f', $cx + cos($angle) * $r, $cy + sin($angle) * $r);
            }

            if ($points === []) {
                continue;
            }

            $fill = ! empty($layer['fill']) ? $layer['color'] : 'none';
            $fillOpacity = ! empty($layer['fill']) ? '0.16' : '0';
            $dash = ! empty($layer['dash']) ? ' stroke-dasharray="5,3"' : '';
            $parts[] = sprintf(
                '<polygon points="%s" fill="%s" fill-opacity="%s" stroke="%s" stroke-width="2"%s/>',
                implode(' ', $points),
                $fill,
                $fillOpacity,
                $layer['color'],
                $dash,
            );

            foreach ($points as $point) {
                [$x, $y] = explode(',', $point);
                $parts[] = sprintf('<circle cx="%s" cy="%s" r="2.4" fill="%s"/>', $x, $y, $layer['color']);
            }
        }

        $parts[] = '</svg>';

        return implode('', $parts);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<float|null>  $values
     * @param  list<array<string, mixed>>  $events
     * @param  list<array<string, string>>  $periods
     */
    public function trendSvg(array $labels, array $values, array $events = [], array $periods = [], int $width = 540, int $height = 220): string
    {
        $left = 38;
        $right = 14;
        $top = 18;
        $bottom = 34;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $count = max(1, count($values));

        $parts = [];
        $parts[] = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">', $width, $height, $width, $height);
        $parts[] = sprintf('<rect width="%d" height="%d" fill="#ffffff"/>', $width, $height);

        foreach ([0, 25, 50, 75, 100] as $tick) {
            $y = $top + $plotHeight - ($tick / 100) * $plotHeight;
            $parts[] = sprintf('<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" stroke="#e2e8f0" stroke-width="1"/>', $left, $y, $width - $right, $y);
            $parts[] = sprintf('<text x="%d" y="%.1f" text-anchor="end" font-size="8" fill="#64748b" font-family="DejaVu Sans, sans-serif">%d</text>', $left - 4, $y + 3, $tick);
        }

        $xFor = fn (int $index): float => $count === 1
            ? $left + $plotWidth / 2
            : $left + ($index / ($count - 1)) * $plotWidth;
        $yFor = fn (float $value): float => $top + $plotHeight - (max(0, min(100, $value)) / 100) * $plotHeight;

        $periodIndex = [];
        foreach ($periods as $index => $period) {
            $periodIndex[$period['value']] = $index;
        }

        foreach ($events as $event) {
            $periodKey = $event['period'] ?? null;
            if ($periodKey === null || ! isset($periodIndex[$periodKey])) {
                continue;
            }
            $x = $xFor($periodIndex[$periodKey]);
            $color = match ($event['type'] ?? 'other') {
                'injury' => '#dc2626',
                'competition' => '#2563eb',
                'belt_exam' => '#7c3aed',
                default => '#64748b',
            };
            $parts[] = sprintf('<line x1="%.1f" y1="%d" x2="%.1f" y2="%d" stroke="%s" stroke-width="1" stroke-dasharray="3,3" opacity="0.55"/>', $x, $top, $x, $top + $plotHeight, $color);
            $parts[] = sprintf('<circle cx="%.1f" cy="%d" r="3" fill="%s"/>', $x, $top, $color);
        }

        $segments = [];
        $current = [];
        foreach ($values as $index => $value) {
            if ($value === null) {
                if ($current !== []) {
                    $segments[] = $current;
                    $current = [];
                }

                continue;
            }
            $current[] = sprintf('%.1f,%.1f', $xFor($index), $yFor((float) $value));
        }
        if ($current !== []) {
            $segments[] = $current;
        }

        foreach ($segments as $segment) {
            if (count($segment) > 1) {
                $parts[] = sprintf('<polyline points="%s" fill="none" stroke="#0f766e" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>', implode(' ', $segment));
            }
        }

        foreach ($values as $index => $value) {
            if ($value === null) {
                continue;
            }
            $parts[] = sprintf('<circle cx="%.1f" cy="%.1f" r="3" fill="#0f766e"/>', $xFor($index), $yFor((float) $value));
            $parts[] = sprintf('<text x="%.1f" y="%.1f" text-anchor="middle" font-size="7.5" fill="#0f766e" font-family="DejaVu Sans, sans-serif">%d</text>', $xFor($index), $yFor((float) $value) - 6, round((float) $value));
        }

        foreach ($labels as $index => $label) {
            $step = $count > 10 ? 2 : 1;
            if ($index % $step !== 0 && $index !== $count - 1) {
                continue;
            }
            $text = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            $parts[] = sprintf('<text x="%.1f" y="%d" text-anchor="middle" font-size="8" fill="#475569" font-family="DejaVu Sans, sans-serif">%s</text>', $xFor($index), $height - 12, $text);
        }

        $parts[] = '</svg>';

        return implode('', $parts);
    }
}
