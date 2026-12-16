<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\User;
use App\Services\AlertService;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        AnalyticsService $analytics,
        AlertService $alertService,
    ): Response {
        $user = $request->user();

        if ($user->isStaff()) {
            return $this->staffDashboard($user, $analytics, $alertService);
        }

        return $this->personalDashboard($request, $user, $analytics);
    }

    private function staffDashboard(User $user, AnalyticsService $analytics, AlertService $alertService): Response
    {
        $athleteQuery = Athlete::query()
            ->with(['coach', 'dojo'])
            ->when($user->isAdmin() && $user->dojo_id !== null, fn ($q) => $q->where('dojo_id', $user->dojo_id))
            ->when($user->isCoach() && ! $user->isAdmin(), fn ($q) => $q->where('coach_id', $user->id))
            ->orderBy('full_name');

        $athletes = $athleteQuery->get();
        $athleteIds = $athletes->pluck('id');

        $currentMonth = now()->startOfMonth();

        $finals = Assessment::query()
            ->whereIn('athlete_id', $athleteIds)
            ->where('status', 'final')
            ->orderByDesc('period')
            ->get()
            ->groupBy('athlete_id');

        $activeAthletes = $athletes->where('status', 'active');
        $assessedThisMonth = 0;
        $pending = [];
        $summaries = [];

        foreach ($athletes as $athlete) {
            /** @var Collection<int, Assessment> $athleteFinals */
            $athleteFinals = $finals->get($athlete->id, collect());
            $latest = $athleteFinals->first();
            $previous = $athleteFinals->skip(1)->first();

            $hasCurrentFinal = $athleteFinals->contains(
                fn (Assessment $assessment) => $assessment->period->isSameMonth($currentMonth)
            );

            if ($athlete->status->value === 'active') {
                if ($hasCurrentFinal) {
                    $assessedThisMonth++;
                } else {
                    $pending[] = [
                        'id' => $athlete->id,
                        'full_name' => $athlete->full_name,
                        'belt_rank' => $athlete->belt_rank,
                        'discipline_label' => $athlete->discipline->label(),
                        'coach_name' => $athlete->coach?->name,
                        'photo_url' => $athlete->photo_url,
                    ];
                }
            }

            $summaries[] = [
                'id' => $athlete->id,
                'full_name' => $athlete->full_name,
                'belt_rank' => $athlete->belt_rank,
                'discipline_label' => $athlete->discipline->label(),
                'status' => $athlete->status->value,
                'status_label' => $athlete->status->label(),
                'photo_url' => $athlete->photo_url,
                'age' => $athlete->age,
                'gender_label' => $athlete->gender->label(),
                'latest_overall' => $latest?->overall_score !== null ? (float) $latest->overall_score : null,
                'latest_period_label' => $latest ? $analytics->periodLabel($latest->period->copy()->startOfMonth(), true) : null,
                'delta' => $latest && $previous && $latest->overall_score !== null && $previous->overall_score !== null
                    ? round((float) $latest->overall_score - (float) $previous->overall_score, 2)
                    : null,
            ];
        }

        usort($summaries, fn (array $a, array $b) => ($b['latest_overall'] ?? -1) <=> ($a['latest_overall'] ?? -1));

        $scores = collect($summaries)->pluck('latest_overall')->filter(fn ($v) => $v !== null)->values();

        $alerts = $alertService->recentForUser($user, 5)->map(fn ($alert) => [
            'id' => $alert->id,
            'athlete_id' => $alert->athlete_id,
            'athlete_name' => $alert->athlete?->full_name,
            'type' => $alert->type->value,
            'type_label' => $alert->type->label(),
            'severity' => $alert->severity->value,
            'severity_label' => $alert->severity->label(),
            'message' => $alert->message,
            'read_at' => $alert->read_at?->toISOString(),
            'created_at_label' => $alert->created_at?->copy()->locale('id')->diffForHumans(),
        ])->all();

        return Inertia::render('Dashboard', [
            'mode' => 'staff',
            'currentMonthLabel' => $analytics->periodLabel($currentMonth),
            'stats' => [
                'total_athletes' => $athletes->count(),
                'active_athletes' => $activeAthletes->count(),
                'injured_athletes' => $athletes->where('status', 'injured')->count(),
                'assessed_this_month' => $assessedThisMonth,
                'pending_this_month' => count($pending),
                'average_score' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
                'unread_alerts' => $alertService->unreadCountForUser($user),
            ],
            'alerts' => $alerts,
            'pendingAthletes' => array_slice($pending, 0, 8),
            'athleteSummaries' => array_slice($summaries, 0, 8),
        ]);
    }

    private function personalDashboard(Request $request, User $user, AnalyticsService $analytics): Response
    {
        $children = collect();

        if ($user->isAthlete()) {
            $athlete = $user->athlete;
        } else {
            $children = $user->children()->with('dojo')->orderBy('full_name')->get();
            $childId = $request->integer('child');
            $athlete = $children->firstWhere('id', $childId) ?? $children->first();
        }

        if (! $athlete) {
            return Inertia::render('Dashboard', [
                'mode' => 'empty',
                'children' => $children->map(fn (Athlete $child) => $this->briefAthlete($child))->values()->all(),
            ]);
        }

        $period = $request->string('period')->value() ?: null;
        $compare = $request->string('compare')->value() ?: null;

        $radar = $analytics->radarData($athlete, $period, $compare);
        $trend = $analytics->trendData($athlete, 6);

        $recentAssessments = $athlete->assessments()
            ->where('status', 'final')
            ->orderByDesc('period')
            ->limit(6)
            ->get()
            ->map(fn (Assessment $assessment) => [
                'id' => $assessment->id,
                'period_label' => $analytics->periodLabel($assessment->period->copy()->startOfMonth()),
                'overall_score' => $assessment->overall_score !== null ? (float) $assessment->overall_score : null,
                'phase_label' => $assessment->phase?->label(),
                'status_label' => $assessment->status->label(),
            ])
            ->all();

        return Inertia::render('Dashboard', [
            'mode' => 'personal',
            'viewerRole' => $user->primaryRole()?->value,
            'athlete' => $this->briefAthlete($athlete),
            'children' => $children->map(fn (Athlete $child) => $this->briefAthlete($child))->values()->all(),
            'radar' => $radar,
            'trend' => $trend,
            'recentAssessments' => $recentAssessments,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function briefAthlete(Athlete $athlete): array
    {
        return [
            'id' => $athlete->id,
            'full_name' => $athlete->full_name,
            'photo_url' => $athlete->photo_url,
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
            'dojo_name' => $athlete->dojo?->name,
        ];
    }
}
