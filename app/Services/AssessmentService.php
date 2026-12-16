<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\Discipline;
use App\Enums\DisciplineScope;
use App\Enums\InputType;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Athlete;
use App\Models\Indicator;
use App\Models\RadarProfile;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    public function __construct(
        private readonly NormalizationService $normalization,
        private readonly AttendanceService $attendance,
    ) {}

    /**
     * Profil radar yang berlaku untuk atlet. Profil dengan disiplin yang sama
     * diprioritaskan, lalu profil "both", lalu profil default.
     */
    public function profileForAthlete(Athlete $athlete): ?RadarProfile
    {
        $disciplines = match ($athlete->discipline) {
            Discipline::Kata => ['kata', 'both'],
            Discipline::Kumite => ['kumite', 'both'],
            Discipline::Both => ['both', 'kumite', 'kata'],
        };

        $profiles = RadarProfile::query()
            ->where('dojo_id', $athlete->dojo_id)
            ->whereIn('discipline', $disciplines)
            ->with(['axes.indicator'])
            ->get();

        if ($profiles->isEmpty()) {
            return null;
        }

        $exact = $athlete->discipline->value;

        return $profiles
            ->sortByDesc(function (RadarProfile $profile) use ($exact): int {
                $score = 0;

                if ($profile->discipline->value === $exact) {
                    $score += 100;
                }

                if ($profile->discipline === Discipline::Both) {
                    $score += 20;
                }

                if ($profile->is_default) {
                    $score += 50;
                }

                return $score;
            })
            ->first();
    }

    /**
     * Indikator yang menjadi sumbu penilaian atlet, terurut sesuai profil.
     *
     * @return Collection<int, Indicator>
     */
    public function indicatorsForAthlete(Athlete $athlete): Collection
    {
        $profile = $this->profileForAthlete($athlete);

        if ($profile && $profile->axes->isNotEmpty()) {
            return $profile->axes
                ->map(fn ($axis) => $axis->indicator)
                ->filter(fn (?Indicator $indicator) => $indicator !== null
                    && $indicator->is_active
                    && $this->indicatorAppliesToAthlete($indicator, $athlete))
                ->values();
        }

        $allowedScopes = match ($athlete->discipline) {
            Discipline::Kata => [DisciplineScope::All->value, DisciplineScope::Kata->value],
            Discipline::Kumite => [DisciplineScope::All->value, DisciplineScope::Kumite->value],
            Discipline::Both => array_column(DisciplineScope::cases(), 'value'),
        };

        return Indicator::query()
            ->active()
            ->whereIn('discipline_scope', $allowedScopes)
            ->with('category')
            ->orderBy('id')
            ->get();
    }

    private function indicatorAppliesToAthlete(Indicator $indicator, Athlete $athlete): bool
    {
        if ($indicator->discipline_scope === DisciplineScope::All) {
            return true;
        }

        return match ($athlete->discipline) {
            Discipline::Kata => $indicator->discipline_scope === DisciplineScope::Kata,
            Discipline::Kumite => $indicator->discipline_scope === DisciplineScope::Kumite,
            Discipline::Both => true,
        };
    }

    /**
     * Simpan penilaian baru. Bila ada penilaian terhapus (soft delete) untuk
     * atlet dan periode yang sama, baris tersebut dipulihkan.
     *
     * @param  array{period: string, phase?: ?string, status: string, notes?: ?string, scores?: array<int|string, float|string|null>}  $data
     */
    public function createForAthlete(Athlete $athlete, array $data, User $actor): Assessment
    {
        $period = Carbon::parse($data['period'])->startOfMonth()->toDateString();

        $existing = Assessment::withTrashed()
            ->where('athlete_id', $athlete->id)
            ->whereDate('period', $period)
            ->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'period' => 'Penilaian untuk atlet pada bulan ini sudah ada. Silakan ubah penilaian tersebut.',
            ]);
        }

        if ($existing?->trashed()) {
            $existing->restore();
            $assessment = $existing;
        } else {
            $assessment = new Assessment([
                'athlete_id' => $athlete->id,
                'period' => $period,
            ]);
            $assessment->assessed_by = $actor->id;
        }

        return $this->persist($assessment, $athlete, $data, $actor, true);
    }

    /**
     * @param  array{period?: string, phase?: ?string, status: string, notes?: ?string, scores?: array<int|string, float|string|null>}  $data
     */
    public function update(Assessment $assessment, array $data, User $actor): Assessment
    {
        $athlete = $assessment->athlete;

        if (! $athlete) {
            throw new DomainException('Atlet untuk penilaian ini tidak ditemukan.');
        }

        if ($assessment->isFinal() && ! $actor->isAdmin()) {
            abort(403, 'Penilaian final hanya dapat diubah oleh admin.');
        }

        if (isset($data['period'])) {
            $newPeriod = Carbon::parse($data['period'])->startOfMonth()->toDateString();

            if ($newPeriod !== $assessment->period->toDateString()) {
                $duplicate = Assessment::withTrashed()
                    ->where('athlete_id', $athlete->id)
                    ->whereDate('period', $newPeriod)
                    ->whereKeyNot($assessment->id)
                    ->first();

                if ($duplicate && ! $duplicate->trashed()) {
                    throw ValidationException::withMessages([
                        'period' => 'Sudah ada penilaian untuk atlet pada bulan tersebut.',
                    ]);
                }

                if ($duplicate?->trashed()) {
                    return DB::transaction(function () use ($duplicate, $assessment, $athlete, $data, $actor): Assessment {
                        $duplicate->forceDelete();

                        return $this->persist($assessment, $athlete, $data, $actor, false);
                    });
                }
            }
        }

        return $this->persist($assessment, $athlete, $data, $actor, false);
    }

    /**
     * Simpan satu nilai indikator sebagai draf tanpa menimpa penilaian final
     * dan tanpa menghapus skor indikator lain yang sudah tersimpan.
     *
     * @return string "saved" atau "final_locked"
     */
    public function saveDraftScore(Athlete $athlete, Indicator $indicator, Carbon $period, float $rawValue, User $actor): string
    {
        $period = $period->copy()->startOfMonth();

        $existing = Assessment::withTrashed()
            ->where('athlete_id', $athlete->id)
            ->whereDate('period', $period->toDateString())
            ->with('scores')
            ->first();

        if ($existing && ! $existing->trashed() && $existing->isFinal()) {
            return 'final_locked';
        }

        $scores = [];
        foreach ($existing?->scores ?? [] as $score) {
            $scores[$score->indicator_id] = (float) $score->raw_value;
        }

        $scores[$indicator->id] = $rawValue;

        $data = [
            'period' => $period->toDateString(),
            'phase' => $existing?->phase?->value,
            'status' => AssessmentStatus::Draft->value,
            'notes' => $existing?->notes,
            'scores' => $scores,
        ];

        if ($existing?->trashed()) {
            $this->createForAthlete($athlete, $data, $actor);
        } elseif ($existing) {
            $this->update($existing, $data, $actor);
        } else {
            $this->createForAthlete($athlete, $data, $actor);
        }

        return 'saved';
    }

    /**
     * Hitung ulang skor indikator computed (kehadiran) dan skor akhir untuk
     * penilaian yang sudah ada, misalnya setelah kehadiran sesi diperbarui.
     */
    public function refreshComputedScores(Assessment $assessment): ?Assessment
    {
        if ($assessment->trashed()) {
            return null;
        }

        $athlete = $assessment->athlete;

        if (! $athlete) {
            return null;
        }

        $period = $assessment->period->copy()->startOfMonth();
        $indicators = $this->indicatorsForAthlete($athlete);
        $computedIndicators = $indicators->filter(
            fn (Indicator $indicator) => $indicator->input_type === InputType::Computed,
        );

        if ($computedIndicators->isEmpty()) {
            return $assessment;
        }

        foreach ($computedIndicators as $indicator) {
            $raw = $this->attendance->monthlyPercentage($athlete, $period);

            AssessmentScore::updateOrCreate(
                [
                    'assessment_id' => $assessment->id,
                    'indicator_id' => $indicator->id,
                ],
                [
                    'raw_value' => round($raw, 2),
                    'normalized_score' => round(max(0, min(100, $raw)), 2),
                    'norm_id' => null,
                ]
            );
        }

        if ($assessment->isFinal()) {
            $assessment->update([
                'overall_score' => $this->computeOverall($assessment->scores()->get(), $indicators),
            ]);
        }

        return $assessment->fresh(['scores.indicator', 'athlete']);
    }

    /**
     * @param  array{period?: string, phase?: ?string, status: string, notes?: ?string, scores?: array<int|string, float|string|null>}  $data
     */
    private function persist(Assessment $assessment, Athlete $athlete, array $data, User $actor, bool $creating): Assessment
    {
        $period = isset($data['period'])
            ? Carbon::parse($data['period'])->startOfMonth()
            : $assessment->period->copy()->startOfMonth();

        $status = AssessmentStatus::from($data['status']);
        $isFinal = $status === AssessmentStatus::Final;
        $indicators = $this->indicatorsForAthlete($athlete);
        $submitted = $data['scores'] ?? [];

        $computedInputs = [];
        $scoreRows = [];
        $missing = [];

        foreach ($indicators as $indicator) {
            if ($indicator->input_type === InputType::Computed) {
                $raw = $this->attendance->monthlyPercentage($athlete, $period);
                $scoreRows[$indicator->id] = [
                    'raw_value' => $raw,
                    'normalized_score' => round(max(0, min(100, $raw)), 2),
                    'norm_id' => null,
                ];

                continue;
            }

            $value = $submitted[$indicator->id] ?? $submitted[(string) $indicator->id] ?? null;

            if ($value === null || $value === '') {
                if ($isFinal) {
                    $missing[] = $indicator->name;
                }

                continue;
            }

            if (! is_numeric($value)) {
                throw ValidationException::withMessages([
                    "scores.{$indicator->id}" => "Nilai untuk {$indicator->name} harus berupa angka.",
                ]);
            }

            $raw = (float) $value;

            try {
                $result = $this->normalization->score($indicator, $athlete, $period, $raw);
            } catch (DomainException $e) {
                throw ValidationException::withMessages([
                    "scores.{$indicator->id}" => $e->getMessage(),
                ]);
            }

            $scoreRows[$indicator->id] = [
                'raw_value' => $raw,
                'normalized_score' => $result['score'],
                'norm_id' => $result['norm']?->id,
            ];
        }

        if ($isFinal && $missing !== []) {
            throw ValidationException::withMessages([
                'scores' => 'Penilaian final membutuhkan nilai untuk semua indikator: '.implode(', ', $missing).'.',
            ]);
        }

        $overall = $isFinal ? $this->computeOverallFromRows($scoreRows, $indicators) : null;

        return DB::transaction(function () use ($assessment, $athlete, $period, $data, $actor, $creating, $status, $scoreRows, $overall): Assessment {
            $assessment->fill([
                'athlete_id' => $athlete->id,
                'period' => $period->toDateString(),
                'phase' => $data['phase'] ?? null,
                'status' => $status,
                'overall_score' => $overall,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($creating || $assessment->assessed_by === null) {
                $assessment->assessed_by = $actor->id;
            }

            $assessment->save();

            $keepIds = array_keys($scoreRows);

            $assessment->scores()
                ->whereNotIn('indicator_id', $keepIds ?: [0])
                ->delete();

            foreach ($scoreRows as $indicatorId => $row) {
                AssessmentScore::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'indicator_id' => $indicatorId,
                    ],
                    [
                        'raw_value' => round($row['raw_value'], 2),
                        'normalized_score' => $row['normalized_score'],
                        'norm_id' => $row['norm_id'],
                    ]
                );
            }

            return $assessment->fresh(['scores.indicator', 'athlete']);
        });
    }

    /**
     * Rata-rata berbobot skor ternormalisasi memakai default_weight indikator.
     *
     * @param  Collection<int, AssessmentScore>  $scores
     * @param  Collection<int, Indicator>  $indicators
     */
    public function computeOverall(Collection $scores, Collection $indicators): ?float
    {
        $weights = $indicators->mapWithKeys(fn (Indicator $i) => [$i->id => (float) $i->default_weight]);
        $rows = $scores->map(fn ($score) => [
            'indicator_id' => $score->indicator_id,
            'normalized_score' => (float) $score->normalized_score,
        ]);

        return $this->computeWeighted($rows, $weights);
    }

    /**
     * @param  array<int, array{raw_value: float, normalized_score: float, norm_id: ?int}>  $scoreRows
     * @param  Collection<int, Indicator>  $indicators
     */
    public function computeOverallFromRows(array $scoreRows, Collection $indicators): ?float
    {
        $weights = $indicators->mapWithKeys(fn (Indicator $i) => [$i->id => (float) $i->default_weight]);
        $rows = [];

        foreach ($scoreRows as $indicatorId => $row) {
            $rows[] = [
                'indicator_id' => $indicatorId,
                'normalized_score' => (float) $row['normalized_score'],
            ];
        }

        return $this->computeWeighted($rows, $weights);
    }

    /**
     * @param  iterable<int, array{indicator_id: int, normalized_score: float}>  $rows
     * @param  Collection<int, float>  $weights
     */
    public function computeWeighted(iterable $rows, Collection $weights): ?float
    {
        $totalWeight = 0.0;
        $total = 0.0;

        foreach ($rows as $row) {
            $weight = (float) ($weights[$row['indicator_id']] ?? 0);

            if ($weight <= 0) {
                continue;
            }

            $total += (float) $row['normalized_score'] * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            return null;
        }

        return round($total / $totalWeight, 2);
    }

    /**
     * Label tampilan untuk status peran (dipakai di beberapa tempat).
     */
    public function canEditFinal(User $user): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }
}
