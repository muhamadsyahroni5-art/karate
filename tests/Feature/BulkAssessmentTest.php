<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\User;
use App\Services\AssessmentService;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BulkAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private Dojo $dojo;

    private User $coach;

    private Athlete $athlete;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CoreSeeder::class);
        $this->dojo = Dojo::query()->firstOrFail();
        $this->coach = $this->userWithRole('coach', $this->dojo);
        $this->athlete = $this->makeAthlete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeAthlete(array $attributes = []): Athlete
    {
        return Athlete::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $this->coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'weight_kg' => 60,
            'discipline' => 'both',
            'status' => 'active',
            ...$attributes,
        ]);
    }

    private function indicator(string $code): Indicator
    {
        return Indicator::query()->where('code', $code)->firstOrFail();
    }

    /**
     * @param  array<string, float>  $overrides
     * @return array<int, float>
     */
    private function scores(array $overrides = []): array
    {
        $defaults = [
            'speed' => 4.4,
            'strength_power' => 47.5,
            'endurance' => 13,
            'kihon' => 5.5,
            'mental' => 3,
            'kata' => 67.5,
            'kumite' => 60,
            'agility_flexibility' => 11.75,
        ];

        return Indicator::query()
            ->whereIn('code', array_keys($defaults))
            ->get()
            ->mapWithKeys(fn (Indicator $indicator) => [
                $indicator->id => $overrides[$indicator->code] ?? $defaults[$indicator->code],
            ])
            ->all();
    }

    private function csv(string $content, string $name = 'nilai.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_coach_can_open_bulk_input_page(): void
    {
        $speed = $this->indicator('speed');

        $this->actingAs($this->coach)
            ->get(route('bulk-assessments.index', ['period' => '2026-03', 'indicator_id' => $speed->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assessments/Bulk')
                ->where('period', '2026-03-01')
                ->where('selected_indicator_id', $speed->id)
                ->has('indicators')
                ->where('indicators', fn ($items) => collect($items)->contains('code', 'speed')
                    && collect($items)->every(fn ($item) => $item['code'] !== 'attendance'))
                ->has('athletes', 1)
                ->where('athletes.0.id', $this->athlete->id)
                ->where('athletes.0.applicable', true)
                ->where('athletes.0.assessment_status', 'none'));
    }

    public function test_bulk_store_creates_drafts_merges_scores_and_skips_final_assessments(): void
    {
        $second = $this->makeAthlete(['full_name' => 'Atlet Kedua']);
        $finalAthlete = $this->makeAthlete(['full_name' => 'Atlet Final']);
        $speed = $this->indicator('speed');
        $mental = $this->indicator('mental');
        $service = app(AssessmentService::class);

        $service->createForAthlete($this->athlete, [
            'period' => '2026-03',
            'status' => 'draft',
            'scores' => [$speed->id => 4.4, $mental->id => 3],
        ], $this->coach);

        $finalAssessment = $service->createForAthlete($finalAthlete, [
            'period' => '2026-03',
            'status' => 'final',
            'scores' => $this->scores(),
        ], $this->coach);

        $this->actingAs($this->coach)
            ->post(route('bulk-assessments.store'), [
                'period' => '2026-03',
                'indicator_id' => $speed->id,
                'values' => [
                    $this->athlete->id => 4.1,
                    $second->id => 4.4,
                    $finalAthlete->id => 3.5,
                ],
            ])
            ->assertRedirect(route('bulk-assessments.index', [
                'period' => '2026-03-01',
                'indicator_id' => $speed->id,
            ]))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, '2 atlet')
                && str_contains($message, '1 penilaian final'));

        $firstDraft = Assessment::query()
            ->where('athlete_id', $this->athlete->id)
            ->whereDate('period', '2026-03-01')
            ->with('scores')
            ->firstOrFail();

        $this->assertSame('draft', $firstDraft->status->value);
        $this->assertCount(3, $firstDraft->scores);
        $this->assertEqualsWithDelta(4.1, (float) $firstDraft->scores->firstWhere('indicator_id', $speed->id)->raw_value, 0.001);
        $this->assertNotNull($firstDraft->scores->firstWhere('indicator_id', $mental->id));

        $secondDraft = Assessment::query()
            ->where('athlete_id', $second->id)
            ->whereDate('period', '2026-03-01')
            ->with('scores')
            ->firstOrFail();

        $this->assertSame('draft', $secondDraft->status->value);
        $this->assertCount(2, $secondDraft->scores);
        $this->assertEqualsWithDelta(4.4, (float) $secondDraft->scores->first()->raw_value, 0.001);

        $finalAssessment->refresh()->load('scores');
        $this->assertSame('final', $finalAssessment->status->value);
        $this->assertEqualsWithDelta(4.4, (float) $finalAssessment->scores->firstWhere('indicator_id', $speed->id)->raw_value, 0.001);
    }

    public function test_bulk_store_rejects_athlete_outside_coach_scope(): void
    {
        $otherCoach = $this->userWithRole('coach', $this->dojo);
        $foreign = $this->makeAthlete(['coach_id' => $otherCoach->id]);
        $speed = $this->indicator('speed');

        $this->actingAs($this->coach)
            ->from(route('bulk-assessments.index'))
            ->post(route('bulk-assessments.store'), [
                'period' => '2026-03',
                'indicator_id' => $speed->id,
                'values' => [$foreign->id => 4.4],
            ])
            ->assertSessionHasErrors("values.{$foreign->id}");

        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_bulk_store_rejects_computed_indicator(): void
    {
        $attendance = $this->indicator('attendance');

        $this->actingAs($this->coach)
            ->from(route('bulk-assessments.index'))
            ->post(route('bulk-assessments.store'), [
                'period' => '2026-03',
                'indicator_id' => $attendance->id,
                'values' => [$this->athlete->id => 80],
            ])
            ->assertSessionHasErrors('indicator_id');

        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_csv_import_creates_drafts_reports_errors_and_skips_final(): void
    {
        $finalAthlete = $this->makeAthlete(['full_name' => 'Atlet Final']);
        $speed = $this->indicator('speed');
        $mental = $this->indicator('mental');
        $service = app(AssessmentService::class);

        $finalAssessment = $service->createForAthlete($finalAthlete, [
            'period' => '2026-03',
            'status' => 'final',
            'scores' => $this->scores(),
        ], $this->coach);

        $csv = implode("\n", [
            'athlete_id,indicator_code,raw_value',
            "{$this->athlete->id},speed,4.1",
            "{$this->athlete->id},mental,4",
            "{$this->athlete->id},tidak_ada,99",
            '999999,speed,4.4',
            "{$finalAthlete->id},speed,3.5",
        ]);

        $response = $this->actingAs($this->coach)
            ->post(route('bulk-assessments.import'), [
                'period' => '2026-03',
                'file' => $this->csv($csv),
            ]);

        $response->assertRedirect(route('bulk-assessments.index', ['period' => '2026-03-01']));
        $response->assertSessionHas('success', fn (string $message) => str_contains($message, '2 nilai')
            && str_contains($message, '1 baris') && str_contains($message, '2 baris memiliki kesalahan'));

        $errors = session('import_errors');
        $this->assertCount(2, $errors);
        $this->assertStringContainsString('Baris 4', $errors[0]);
        $this->assertStringContainsString('Baris 5', $errors[1]);

        $draft = Assessment::query()
            ->where('athlete_id', $this->athlete->id)
            ->whereDate('period', '2026-03-01')
            ->with('scores')
            ->firstOrFail();

        $this->assertSame('draft', $draft->status->value);
        $this->assertCount(3, $draft->scores);
        $this->assertEqualsWithDelta(4.1, (float) $draft->scores->firstWhere('indicator_id', $speed->id)->raw_value, 0.001);
        $this->assertEqualsWithDelta(4.0, (float) $draft->scores->firstWhere('indicator_id', $mental->id)->raw_value, 0.001);

        $finalAssessment->refresh()->load('scores');
        $this->assertEqualsWithDelta(4.4, (float) $finalAssessment->scores->firstWhere('indicator_id', $speed->id)->raw_value, 0.001);
    }

    public function test_csv_import_accepts_semicolon_delimiter_and_rejects_invalid_file(): void
    {
        $csv = "athlete_id;indicator_code;raw_value\n{$this->athlete->id};speed;4.15\n";

        $this->actingAs($this->coach)
            ->post(route('bulk-assessments.import'), [
                'period' => '2026-03',
                'file' => $this->csv($csv),
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assessments', [
            'athlete_id' => $this->athlete->id,
            'status' => 'draft',
        ]);

        $this->actingAs($this->coach)
            ->from(route('bulk-assessments.index'))
            ->post(route('bulk-assessments.import'), [
                'period' => '2026-03',
                'file' => $this->csv("nama,nilai\nA,1\n", 'salah.csv'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_csv_template_contains_only_accessible_manual_indicators(): void
    {
        $otherCoach = $this->userWithRole('coach', $this->dojo);
        $foreign = $this->makeAthlete([
            'coach_id' => $otherCoach->id,
            'full_name' => 'Atlet Rahasia',
        ]);

        $response = $this->actingAs($this->coach)
            ->get(route('bulk-assessments.template', ['period' => '2026-03']));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('athlete_id,indicator_code,raw_value', $content);
        $this->assertStringContainsString("{$this->athlete->id},speed,", $content);
        $this->assertStringNotContainsString("{$foreign->id},speed,", $content);
        $this->assertStringNotContainsString('attendance', $content);
    }

    public function test_athlete_and_parent_cannot_access_bulk_pages(): void
    {
        $athleteUser = $this->userWithRole('athlete', $this->dojo);
        $parent = $this->userWithRole('parent', $this->dojo);

        $this->actingAs($athleteUser)->get(route('bulk-assessments.index'))->assertForbidden();
        $this->actingAs($parent)->get(route('bulk-assessments.index'))->assertForbidden();
        $this->actingAs($athleteUser)->post(route('bulk-assessments.store'), [])->assertForbidden();
        $this->actingAs($parent)->post(route('bulk-assessments.import'), [])->assertForbidden();
    }
}
