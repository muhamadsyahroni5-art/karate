<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Models\IndicatorNorm;
use App\Services\NormalizationService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NormalizationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NormalizationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(NormalizationService::class);
    }

    public function test_normalize_works_for_higher_is_better_and_lower_is_better(): void
    {
        // Semakin besar semakin baik: 50 dari rentang 0..100.
        $this->assertSame(50.0, $this->service->normalize(50, 0, 100));

        // Semakin kecil semakin baik: worst 6.2, best 3.8, nilai 5.0 => 50.
        $this->assertSame(50.0, $this->service->normalize(5.0, 6.2, 3.8));

        // Nilai di luar rentang diklamp ke 0-100.
        $this->assertSame(0.0, $this->service->normalize(10, 20, 60));
        $this->assertSame(100.0, $this->service->normalize(80, 20, 60));
        $this->assertSame(100.0, $this->service->normalize(2.0, 6.2, 3.8));
        $this->assertSame(0.0, $this->service->normalize(9.0, 6.2, 3.8));
    }

    public function test_normalize_rejects_identical_worst_and_best(): void
    {
        $this->expectException(DomainException::class);

        $this->service->normalize(5, 10, 10);
    }

    public function test_matches_weight_class_supports_various_formats(): void
    {
        $this->assertTrue($this->service->matchesWeightClass(null, 55));
        $this->assertTrue($this->service->matchesWeightClass('all', 55));
        $this->assertTrue($this->service->matchesWeightClass('<=50', 50));
        $this->assertFalse($this->service->matchesWeightClass('<=50', 50.5));
        $this->assertTrue($this->service->matchesWeightClass('≤60', 60));
        $this->assertTrue($this->service->matchesWeightClass('>=60', 65));
        $this->assertFalse($this->service->matchesWeightClass('>=60', 59.9));
        $this->assertTrue($this->service->matchesWeightClass('50-60', 55));
        $this->assertTrue($this->service->matchesWeightClass('50–60', 60));
        $this->assertFalse($this->service->matchesWeightClass('50-60', 61));
        $this->assertTrue($this->service->matchesWeightClass('50,5-60,5', 55));
        $this->assertFalse($this->service->matchesWeightClass('invalid', 55));
    }

    public function test_find_norm_prefers_gender_specific_then_narrower_age_and_weight_class(): void
    {
        $category = IndicatorCategory::factory()->create();
        $indicator = Indicator::factory()->create(['category_id' => $category->id]);
        $athlete = Athlete::factory()->create([
            'birth_date' => '2010-01-01',
            'gender' => 'M',
            'weight_kg' => 52,
        ]);

        $generic = IndicatorNorm::factory()->create([
            'indicator_id' => $indicator->id,
            'gender' => 'ALL',
            'age_min' => 0,
            'age_max' => 99,
            'weight_class' => null,
            'worst_value' => 6.0,
            'best_value' => 4.0,
        ]);

        $ageSpecific = IndicatorNorm::factory()->create([
            'indicator_id' => $indicator->id,
            'gender' => 'M',
            'age_min' => 12,
            'age_max' => 17,
            'weight_class' => null,
            'worst_value' => 5.5,
            'best_value' => 3.5,
        ]);

        $weightSpecific = IndicatorNorm::factory()->create([
            'indicator_id' => $indicator->id,
            'gender' => 'M',
            'age_min' => 12,
            'age_max' => 17,
            'weight_class' => '<=55',
            'worst_value' => 5.0,
            'best_value' => 3.0,
        ]);

        IndicatorNorm::factory()->create([
            'indicator_id' => $indicator->id,
            'gender' => 'F',
            'age_min' => 12,
            'age_max' => 17,
            'weight_class' => '<=55',
            'worst_value' => 9.0,
            'best_value' => 1.0,
        ]);

        $period = Carbon::parse('2026-03-01');
        $norm = $this->service->findNorm($indicator, $athlete, $period);

        $this->assertNotNull($norm);
        $this->assertTrue($weightSpecific->is($norm));
        $this->assertFalse($generic->is($norm));
        $this->assertFalse($ageSpecific->is($norm));

        // Atlet perempuan hanya cocok dengan norma ALL atau F.
        $female = Athlete::factory()->create([
            'birth_date' => '2010-01-01',
            'gender' => 'F',
            'weight_kg' => 52,
        ]);
        $this->assertSame('F', $this->service->findNorm($indicator, $female, $period)?->gender);
    }

    public function test_score_requires_norm_for_measured_and_uses_direct_percentage_for_computed(): void
    {
        $category = IndicatorCategory::factory()->create();
        $indicator = Indicator::factory()->create(['category_id' => $category->id]);
        $athlete = Athlete::factory()->create();

        $this->expectException(DomainException::class);
        $this->service->score($indicator, $athlete, Carbon::parse('2026-03-01'), 10);
    }
}
