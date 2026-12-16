<?php

namespace App\Services;

use App\Enums\InputType;
use App\Models\Athlete;
use App\Models\Indicator;
use App\Models\IndicatorNorm;
use Carbon\CarbonInterface;
use DomainException;

class NormalizationService
{
    /**
     * Cari norma yang paling sesuai untuk atlet pada periode tertentu.
     * Prioritas: jenis kelamin spesifik > ALL, kelas berat spesifik > umum,
     * lalu rentang usia paling sempit.
     */
    public function findNorm(Indicator $indicator, Athlete $athlete, CarbonInterface $period): ?IndicatorNorm
    {
        $age = $athlete->ageAt($period);
        $gender = $athlete->gender->value;
        $weight = (float) $athlete->weight_kg;

        return $indicator->norms()
            ->get()
            ->filter(function (IndicatorNorm $norm) use ($age, $gender, $weight): bool {
                $genderMatches = in_array($norm->gender, [$gender, 'ALL'], true);
                $ageMatches = $age >= $norm->age_min && $age <= $norm->age_max;

                return $genderMatches
                    && $ageMatches
                    && $this->matchesWeightClass($norm->weight_class, $weight);
            })
            ->sortByDesc(fn (IndicatorNorm $norm): int => $this->specificityScore($norm, $gender, $age))
            ->first();
    }

    /**
     * Normalisasi nilai mentah ke skor 0-100.
     * Rumus bekerja untuk arah higher_is_better maupun lower_is_better.
     */
    public function normalize(float $raw, float $worst, float $best): float
    {
        if ($best === $worst) {
            throw new DomainException('Nilai best dan worst norma tidak boleh sama.');
        }

        $score = (($raw - $worst) / ($best - $worst)) * 100;

        return round(max(0, min(100, $score)), 2);
    }

    /**
     * @return array{score: float, norm: ?IndicatorNorm}
     */
    public function score(Indicator $indicator, Athlete $athlete, CarbonInterface $period, float $raw): array
    {
        if ($indicator->input_type === InputType::Computed) {
            return [
                'score' => round(max(0, min(100, $raw)), 2),
                'norm' => null,
            ];
        }

        $norm = $this->findNorm($indicator, $athlete, $period);

        if (! $norm) {
            throw new DomainException("Norma untuk indikator \"{$indicator->name}\" belum diatur untuk kategori atlet ini.");
        }

        return [
            'score' => $this->normalize($raw, (float) $norm->worst_value, (float) $norm->best_value),
            'norm' => $norm,
        ];
    }

    /**
     * Format weight_class yang didukung: null/"all", "<=50", "<50", ">=60",
     * ">60", "50-60", atau "50 - 60".
     */
    public function matchesWeightClass(?string $weightClass, float $weight): bool
    {
        if ($weightClass === null || trim($weightClass) === '') {
            return true;
        }

        $value = strtolower(trim($weightClass));
        $value = str_replace(',', '.', $value);

        if (in_array($value, ['all', 'semua', '*'], true)) {
            return true;
        }

        if (preg_match('/^(?:<=|≤)\s*(\d+(?:\.\d+)?)$/u', $value, $m)) {
            return $weight <= (float) $m[1];
        }

        if (preg_match('/^<\s*(\d+(?:\.\d+)?)$/', $value, $m)) {
            return $weight < (float) $m[1];
        }

        if (preg_match('/^(?:>=|≥)\s*(\d+(?:\.\d+)?)$/u', $value, $m)) {
            return $weight >= (float) $m[1];
        }

        if (preg_match('/^>\s*(\d+(?:\.\d+)?)$/', $value, $m)) {
            return $weight > (float) $m[1];
        }

        if (preg_match('/^(\d+(?:\.\d+)?)\s*[-–]\s*(\d+(?:\.\d+)?)$/u', $value, $m)) {
            return $weight >= (float) $m[1] && $weight <= (float) $m[2];
        }

        if (is_numeric($value)) {
            return abs($weight - (float) $value) <= 2.5;
        }

        return false;
    }

    private function specificityScore(IndicatorNorm $norm, string $gender, int $age): int
    {
        $score = 0;

        if ($norm->gender === $gender) {
            $score += 1000;
        }

        if ($norm->weight_class !== null && trim($norm->weight_class) !== '' && ! in_array(strtolower(trim($norm->weight_class)), ['all', 'semua', '*'], true)) {
            $score += 100;
        }

        $span = max(1, $norm->age_max - $norm->age_min);
        $score += max(0, 100 - $span);

        if ($age >= $norm->age_min && $age <= $norm->age_max) {
            $score += 1;
        }

        return $score;
    }
}
