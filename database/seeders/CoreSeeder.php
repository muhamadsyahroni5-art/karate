<?php

namespace Database\Seeders;

use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Models\IndicatorNorm;
use App\Models\RadarProfile;
use Illuminate\Database\Seeder;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $dojo = Dojo::firstOrCreate(
            ['name' => 'Dojo Karate Nusantara'],
            ['city' => 'Jakarta'],
        );

        $categories = collect([
            ['code' => 'physical', 'name' => 'Fisik', 'sort_order' => 1],
            ['code' => 'technical', 'name' => 'Teknik', 'sort_order' => 2],
            ['code' => 'tactical', 'name' => 'Taktik', 'sort_order' => 3],
            ['code' => 'mental', 'name' => 'Mental', 'sort_order' => 4],
            ['code' => 'attendance', 'name' => 'Konsistensi', 'sort_order' => 5],
        ])->mapWithKeys(function (array $category) {
            $model = IndicatorCategory::firstOrCreate(
                ['code' => $category['code']],
                ['name' => $category['name'], 'sort_order' => $category['sort_order']],
            );

            return [$category['code'] => $model];
        });

        $indicators = [
            [
                'code' => 'speed',
                'category' => 'physical',
                'name' => 'Kecepatan',
                'unit' => 'detik',
                'guidance' => 'Sprint 10 m atau waktu reaksi. Catat waktu terbaik dalam detik (semakin kecil semakin baik).',
                'direction' => 'lower_is_better',
                'input_type' => 'measured',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 6.20, 'best_value' => 3.80],
                    ['gender' => 'M', 'age_min' => 15, 'age_max' => 18, 'weight_class' => null, 'worst_value' => 5.20, 'best_value' => 3.60],
                    ['gender' => 'F', 'age_min' => 15, 'age_max' => 18, 'weight_class' => null, 'worst_value' => 5.80, 'best_value' => 4.10],
                ],
            ],
            [
                'code' => 'strength_power',
                'category' => 'physical',
                'name' => 'Kekuatan & Daya Ledak',
                'unit' => 'cm',
                'guidance' => 'Lompat vertikal (cm) atau push-up 1 menit. Catat hasil terbaik.',
                'direction' => 'higher_is_better',
                'input_type' => 'measured',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 20, 'best_value' => 60],
                    ['gender' => 'M', 'age_min' => 15, 'age_max' => 18, 'weight_class' => null, 'worst_value' => 30, 'best_value' => 65],
                    ['gender' => 'F', 'age_min' => 15, 'age_max' => 18, 'weight_class' => null, 'worst_value' => 22, 'best_value' => 50],
                ],
            ],
            [
                'code' => 'endurance',
                'category' => 'physical',
                'name' => 'Daya Tahan',
                'unit' => 'level',
                'guidance' => 'Yo-Yo test level atau lari 1,6 km (konversi ke level). Catat level tertinggi.',
                'direction' => 'higher_is_better',
                'input_type' => 'measured',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 8, 'best_value' => 18],
                ],
            ],
            [
                'code' => 'agility_flexibility',
                'category' => 'physical',
                'name' => 'Kelincahan & Fleksibilitas',
                'unit' => 'detik',
                'guidance' => 'T-test kelincahan (detik) atau sit-and-reach. Catat waktu T-test terbaik (semakin kecil semakin baik).',
                'direction' => 'lower_is_better',
                'input_type' => 'measured',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 15, 'best_value' => 8.50],
                ],
            ],
            [
                'code' => 'kihon',
                'category' => 'technical',
                'name' => 'Teknik Dasar (Kihon)',
                'unit' => 'skor',
                'guidance' => 'Rubrik pelatih skala 1-10 (1 = sangat kurang, 10 = sangat baik).',
                'direction' => 'higher_is_better',
                'input_type' => 'coach_rating',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 1, 'best_value' => 10],
                ],
            ],
            [
                'code' => 'kata',
                'category' => 'technical',
                'name' => 'Kata',
                'unit' => 'skor',
                'guidance' => 'Skor teknis dan atletik kriteria WKF skala 0-100.',
                'direction' => 'higher_is_better',
                'input_type' => 'coach_rating',
                'discipline_scope' => 'kata',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 40, 'best_value' => 95],
                ],
            ],
            [
                'code' => 'kumite',
                'category' => 'tactical',
                'name' => 'Taktik Kumite',
                'unit' => 'skor',
                'guidance' => 'Rasio poin, akurasi serangan, dan maai. Skor pelatih 0-100.',
                'direction' => 'higher_is_better',
                'input_type' => 'coach_rating',
                'discipline_scope' => 'kumite',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 30, 'best_value' => 90],
                ],
            ],
            [
                'code' => 'mental',
                'category' => 'mental',
                'name' => 'Mental',
                'unit' => 'skor',
                'guidance' => 'Kuesioner ketenangan, konsentrasi, dan percaya diri skala 1-5.',
                'direction' => 'higher_is_better',
                'input_type' => 'questionnaire',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 1, 'best_value' => 5],
                ],
            ],
            [
                'code' => 'attendance',
                'category' => 'attendance',
                'name' => 'Kehadiran Latihan',
                'unit' => 'persen',
                'guidance' => 'Dihitung otomatis dari persentase kehadiran sesi latihan bulan tersebut.',
                'direction' => 'higher_is_better',
                'input_type' => 'computed',
                'discipline_scope' => 'all',
                'default_weight' => 1.00,
                'norms' => [
                    ['gender' => 'ALL', 'age_min' => 0, 'age_max' => 99, 'weight_class' => null, 'worst_value' => 0, 'best_value' => 100],
                ],
            ],
        ];

        $indicatorModels = [];

        foreach ($indicators as $definition) {
            $indicator = Indicator::firstOrCreate(
                ['code' => $definition['code']],
                [
                    'category_id' => $categories[$definition['category']]->id,
                    'name' => $definition['name'],
                    'unit' => $definition['unit'],
                    'guidance' => $definition['guidance'],
                    'direction' => $definition['direction'],
                    'input_type' => $definition['input_type'],
                    'discipline_scope' => $definition['discipline_scope'],
                    'default_weight' => $definition['default_weight'],
                    'is_active' => true,
                ],
            );

            if ($indicator->norms()->doesntExist()) {
                foreach ($definition['norms'] as $norm) {
                    IndicatorNorm::create(['indicator_id' => $indicator->id, ...$norm]);
                }
            }

            $indicatorModels[$definition['code']] = $indicator;
        }

        $profiles = [
            [
                'name' => 'Profil MVP (6 Sumbu)',
                'discipline' => 'both',
                'axes' => ['speed', 'strength_power', 'endurance', 'kihon', 'mental', 'attendance'],
                'labels' => ['Kecepatan', 'Kekuatan', 'Daya Tahan', 'Kihon', 'Mental', 'Kehadiran'],
            ],
            [
                'name' => 'Profil Kumite (8 Sumbu)',
                'discipline' => 'kumite',
                'axes' => ['speed', 'strength_power', 'endurance', 'agility_flexibility', 'kihon', 'kumite', 'mental', 'attendance'],
                'labels' => ['Kecepatan', 'Kekuatan', 'Daya Tahan', 'Kelincahan', 'Kihon', 'Kumite', 'Mental', 'Kehadiran'],
            ],
            [
                'name' => 'Profil Kata (8 Sumbu)',
                'discipline' => 'kata',
                'axes' => ['speed', 'strength_power', 'endurance', 'agility_flexibility', 'kihon', 'kata', 'mental', 'attendance'],
                'labels' => ['Kecepatan', 'Kekuatan', 'Daya Tahan', 'Kelincahan', 'Kihon', 'Kata', 'Mental', 'Kehadiran'],
            ],
        ];

        foreach ($profiles as $profileDefinition) {
            $profile = RadarProfile::firstOrCreate(
                [
                    'dojo_id' => $dojo->id,
                    'name' => $profileDefinition['name'],
                ],
                [
                    'discipline' => $profileDefinition['discipline'],
                    'is_default' => true,
                ],
            );

            if ($profile->axes()->doesntExist()) {
                foreach ($profileDefinition['axes'] as $index => $code) {
                    $profile->axes()->create([
                        'indicator_id' => $indicatorModels[$code]->id,
                        'axis_label' => $profileDefinition['labels'][$index] ?? null,
                        'axis_order' => $index + 1,
                    ]);
                }
            }
        }
    }
}
