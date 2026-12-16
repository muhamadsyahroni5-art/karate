<?php

namespace App\Services;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Enums\EventType;
use App\Mail\NewAlertMail;
use App\Models\Alert;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class AlertService
{
    public function __construct(
        private readonly TrainingLoadService $load,
    ) {}

    /**
     * Jalankan semua pemeriksaan peringatan untuk atlet aktif.
     *
     * @return int jumlah peringatan baru
     */
    public function generateAll(?CarbonInterface $date = null, bool $notify = true, ?User $actor = null): int
    {
        if ($actor !== null && ! $actor->isAdmin() && ! $actor->isCoach()) {
            return 0;
        }

        $created = 0;
        $athletes = Athlete::query()
            ->where('status', 'active')
            ->when($actor !== null, function (Builder $query) use ($actor): void {
                if ($actor->isAdmin()) {
                    if ($actor->dojo_id !== null) {
                        $query->where('dojo_id', $actor->dojo_id);
                    }
                } else {
                    $query->where('coach_id', $actor->id);
                }
            })
            ->with(['dojo', 'coach'])
            ->get();

        foreach ($athletes as $athlete) {
            $created += $this->checkLoadSpike($athlete, $date, $notify);
            $created += $this->checkScoreDecline($athlete, $notify, $date);
            $created += $this->checkMissingAssessment($athlete, $date, $notify);
        }

        return $created;
    }

    public function checkLoadSpike(Athlete $athlete, ?CarbonInterface $date = null, bool $notify = true): int
    {
        $result = $this->load->checkLoadSpike($athlete, $date);

        if (! $result) {
            return 0;
        }

        $baselineMissing = $result['baseline_missing'];
        $loadContext = $this->loadContext($athlete, $date);
        $hasRiskContext = $loadContext['active_injury'] !== null || $loadContext['wellness_concern'];

        $severity = $hasRiskContext
            || (! $baselineMissing && $result['increase_percent'] >= ($result['threshold_percent'] * 1.66))
            ? AlertSeverity::Critical
            : AlertSeverity::Warning;

        $message = $baselineMissing
            ? sprintf(
                'Beban latihan %s dalam 7 hari terakhir mencapai %d AU tanpa baseline 28 hari sebelumnya (ambang beban baru %d AU). Pantau respons latihan dan pastikan kenaikan beban tidak terlalu mendadak.',
                $athlete->full_name,
                $result['current_load'],
                $result['minimum_load'] ?? 0,
            )
            : sprintf(
                'Beban latihan %s dalam 7 hari terakhir naik %s%% dibanding rata-rata 28 hari sebelumnya (beban %d AU, rata-rata %s AU per minggu, ambang %s%%).',
                $athlete->full_name,
                $result['increase_percent'],
                $result['current_load'],
                $result['average_load'],
                $result['threshold_percent'],
            );

        if ($loadContext['active_injury'] !== null) {
            $message .= ' Catatan cedera aktif: '.$loadContext['active_injury']['title'].'.';
        }

        if ($loadContext['wellness'] !== null && $loadContext['wellness_concern']) {
            $message .= sprintf(
                ' Wellness terbaru (%s): kelelahan %d/10, kualitas tidur %d/5.',
                $loadContext['wellness']['log_date_label'],
                $loadContext['wellness']['fatigue'],
                $loadContext['wellness']['sleep_quality'],
            );
        }

        return $this->createIfNew($athlete, AlertType::LoadSpike, $severity, $message, [
            'key' => 'load_spike:'.$result['week_start'],
            ...$result,
            'active_injury' => $loadContext['active_injury'],
            'wellness' => $loadContext['wellness'],
            'wellness_concern' => $loadContext['wellness_concern'],
        ], $notify);
    }

    /**
     * Konteks tambahan untuk peringatan beban: wellness terbaru dan cedera aktif.
     *
     * @return array{
     *     wellness: array<string, mixed>|null,
     *     wellness_concern: bool,
     *     active_injury: array<string, mixed>|null
     * }
     */
    private function loadContext(Athlete $athlete, ?CarbonInterface $date = null): array
    {
        $anchor = Carbon::parse($date ?? now())->startOfDay();

        $wellnessLog = $athlete->wellnessLogs()
            ->whereBetween('log_date', [
                $anchor->copy()->subDays(6)->toDateString(),
                $anchor->toDateString(),
            ])
            ->orderByDesc('log_date')
            ->first();

        $wellness = $wellnessLog === null ? null : [
            'log_date' => $wellnessLog->log_date->toDateString(),
            'log_date_label' => $wellnessLog->log_date->copy()->locale('id')->translatedFormat('d M Y'),
            'sleep_hours' => $wellnessLog->sleep_hours !== null ? (float) $wellnessLog->sleep_hours : null,
            'sleep_quality' => (int) $wellnessLog->sleep_quality,
            'fatigue' => (int) $wellnessLog->fatigue,
        ];

        $wellnessConcern = $wellness !== null
            && ($wellness['fatigue'] >= 7 || $wellness['sleep_quality'] <= 2);

        $injury = $athlete->events()
            ->where('type', EventType::Injury->value)
            ->whereDate('start_date', '<=', $anchor->toDateString())
            ->where(function (Builder $query) use ($anchor): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $anchor->toDateString());
            })
            ->orderByDesc('start_date')
            ->first();

        return [
            'wellness' => $wellness,
            'wellness_concern' => $wellnessConcern,
            'active_injury' => $injury === null ? null : [
                'id' => $injury->id,
                'title' => $injury->title,
                'start_date' => $injury->start_date->toDateString(),
                'end_date' => $injury->end_date?->toDateString(),
            ],
        ];
    }

    public function checkScoreDecline(Athlete $athlete, bool $notify = true, ?CarbonInterface $date = null): int
    {
        $assessments = Assessment::query()
            ->where('athlete_id', $athlete->id)
            ->where('status', 'final')
            ->when($date !== null, fn (Builder $query) => $query->whereDate(
                'period',
                '<=',
                Carbon::parse($date)->endOfMonth()->toDateString(),
            ))
            ->with('scores.indicator')
            ->orderByDesc('period')
            ->get()
            ->keyBy(fn (Assessment $assessment) => $assessment->period->copy()->startOfMonth()->toDateString());

        if ($assessments->isEmpty()) {
            return 0;
        }

        /** @var Assessment $latest */
        $latest = $assessments->first();
        $p0 = $latest->period->copy()->startOfMonth();
        $p1 = $p0->copy()->subMonth()->toDateString();
        $p2 = $p0->copy()->subMonths(2)->toDateString();
        $key0 = $p0->toDateString();

        /** @var Assessment|null $middle */
        $middle = $assessments->get($p1);
        /** @var Assessment|null $oldest */
        $oldest = $assessments->get($p2);

        if (! $middle || ! $oldest) {
            return 0;
        }

        $created = 0;

        if ($this->isDeclining($oldest->overall_score, $middle->overall_score, $latest->overall_score)) {
            $drop = (float) $oldest->overall_score - (float) $latest->overall_score;
            $severity = $drop >= 15 ? AlertSeverity::Critical : AlertSeverity::Warning;
            $created += $this->createIfNew(
                $athlete,
                AlertType::ScoreDecline,
                $severity,
                sprintf(
                    'Skor total %s turun dua bulan berturut-turut (%s → %s → %s).',
                    $athlete->full_name,
                    $oldest->overall_score,
                    $middle->overall_score,
                    $latest->overall_score,
                ),
                [
                    'key' => "score_decline:overall:{$key0}",
                    'period' => $key0,
                    'indicator_id' => null,
                    'scores' => [(float) $oldest->overall_score, (float) $middle->overall_score, (float) $latest->overall_score],
                ],
                $notify,
            );
        }

        $latestScores = $latest->scores->keyBy('indicator_id');
        $middleScores = $middle->scores->keyBy('indicator_id');
        $oldestScores = $oldest->scores->keyBy('indicator_id');

        foreach ($latestScores as $indicatorId => $currentScore) {
            $prev = $middleScores->get($indicatorId);
            $prev2 = $oldestScores->get($indicatorId);

            if (! $prev || ! $prev2) {
                continue;
            }

            if (! $this->isDeclining($prev2->normalized_score, $prev->normalized_score, $currentScore->normalized_score)) {
                continue;
            }

            $indicator = $currentScore->indicator;
            $name = $indicator?->name ?? 'Indikator';
            $drop = (float) $prev2->normalized_score - (float) $currentScore->normalized_score;
            $severity = $drop >= 15 ? AlertSeverity::Critical : AlertSeverity::Warning;

            $created += $this->createIfNew(
                $athlete,
                AlertType::ScoreDecline,
                $severity,
                sprintf(
                    'Skor %s %s turun dua bulan berturut-turut (%s → %s → %s).',
                    $name,
                    $athlete->full_name,
                    $prev2->normalized_score,
                    $prev->normalized_score,
                    $currentScore->normalized_score,
                ),
                [
                    'key' => "score_decline:{$indicatorId}:{$key0}",
                    'period' => $key0,
                    'indicator_id' => $indicatorId,
                    'indicator_name' => $name,
                    'scores' => [(float) $prev2->normalized_score, (float) $prev->normalized_score, (float) $currentScore->normalized_score],
                ],
                $notify,
            );
        }

        return $created;
    }

    public function checkMissingAssessment(Athlete $athlete, ?CarbonInterface $date = null, bool $notify = true): int
    {
        $anchor = Carbon::parse($date ?? now());
        $deadline = (int) config('karate.assessment_deadline_day', 25);

        if ($anchor->day < $deadline) {
            return 0;
        }

        $period = $anchor->copy()->startOfMonth();
        $hasFinal = Assessment::query()
            ->where('athlete_id', $athlete->id)
            ->whereDate('period', $period->toDateString())
            ->where('status', 'final')
            ->exists();

        if ($hasFinal) {
            return 0;
        }

        $monthLabel = $period->copy()->locale('id')->translatedFormat('F Y');

        return $this->createIfNew(
            $athlete,
            AlertType::MissingAssessment,
            AlertSeverity::Info,
            "Penilaian bulan {$monthLabel} untuk {$athlete->full_name} belum difinalkan (batas tanggal {$deadline}).",
            [
                'key' => 'missing_assessment:'.$period->toDateString(),
                'period' => $period->toDateString(),
                'deadline_day' => $deadline,
            ],
            $notify,
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function createIfNew(Athlete $athlete, AlertType $type, AlertSeverity $severity, string $message, array $context, bool $notify = true): int
    {
        $key = $context['key'] ?? null;

        $exists = Alert::query()
            ->where('athlete_id', $athlete->id)
            ->where('type', $type->value)
            ->get()
            ->contains(fn (Alert $alert) => $key !== null && ($alert->context['key'] ?? null) === $key);

        if ($exists) {
            return 0;
        }

        $alert = Alert::create([
            'athlete_id' => $athlete->id,
            'type' => $type,
            'severity' => $severity,
            'message' => $message,
            'context' => $context,
        ]);

        if ($notify) {
            $this->notifyStaff($alert, $athlete);
        }

        return 1;
    }

    public function notifyStaff(Alert $alert, Athlete $athlete): void
    {
        $recipients = User::query()
            ->where('dojo_id', $athlete->dojo_id)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'coach']))
            ->when($athlete->coach_id, function ($query) use ($athlete): void {
                // Admin dojo tetap menerima; pelatih hanya pelatih atlet terkait.
                $query->where(function ($inner) use ($athlete): void {
                    $inner->whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                        ->orWhere('id', $athlete->coach_id);
                });
            })
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Mail::to($recipients)->queue(new NewAlertMail($alert, $athlete));
    }

    /**
     * @return Collection<int, Alert>
     */
    public function recentForUser(User $user, int $limit = 8): Collection
    {
        if (! $user->isStaff()) {
            return collect();
        }

        $query = Alert::query()
            ->with('athlete')
            ->whereHas('athlete', fn ($query) => $this->scopeAthleteQuery($query, $user))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return $limit > 0 ? $query->limit($limit)->get() : $query->get();
    }

    public function unreadCountForUser(User $user): int
    {
        if (! $user->isStaff()) {
            return 0;
        }

        return Alert::query()
            ->whereNull('read_at')
            ->whereHas('athlete', fn ($query) => $this->scopeAthleteQuery($query, $user))
            ->count();
    }

    private function scopeAthleteQuery(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            if ($user->dojo_id !== null) {
                $query->where('dojo_id', $user->dojo_id);
            }

            return;
        }

        $query->where('coach_id', $user->id);
    }

    private function isDeclining(mixed $oldest, mixed $middle, mixed $latest): bool
    {
        if ($oldest === null || $middle === null || $latest === null) {
            return false;
        }

        return (float) $latest < (float) $middle && (float) $middle < (float) $oldest;
    }
}
