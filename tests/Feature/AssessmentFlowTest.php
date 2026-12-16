<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\Indicator;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssessmentFlowTest extends TestCase
{
    use RefreshDatabase;

    private Dojo $dojo;

    private Athlete $athlete;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CoreSeeder::class);
        $this->dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $this->dojo);

        $this->athlete = Athlete::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'weight_kg' => 60,
            'discipline' => 'both',
            'status' => 'active',
        ]);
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

    public function test_coach_can_store_draft_assessment_via_http(): void
    {
        $coach = $this->athlete->coach;
        $speed = Indicator::where('code', 'speed')->firstOrFail();

        $this->actingAs($coach)
            ->post(route('assessments.store', $this->athlete), [
                'period' => '2026-03',
                'phase' => 'general_prep',
                'status' => 'draft',
                'notes' => 'Draf awal',
                'scores' => [$speed->id => 4.4],
            ])
            ->assertRedirect(route('athletes.show', $this->athlete));

        $assessment = Assessment::query()->where('athlete_id', $this->athlete->id)->firstOrFail();

        $this->assertSame('draft', $assessment->status->value);
        $this->assertSame('2026-03-01', $assessment->period->toDateString());
        $this->assertNull($assessment->overall_score);
        $this->assertDatabaseHas('assessment_scores', [
            'assessment_id' => $assessment->id,
            'indicator_id' => $speed->id,
        ]);
    }

    public function test_coach_can_store_final_assessment_via_http(): void
    {
        $coach = $this->athlete->coach;

        $this->actingAs($coach)
            ->post(route('assessments.store', $this->athlete), [
                'period' => '2026-03',
                'phase' => 'competition',
                'status' => 'final',
                'notes' => 'Final Maret',
                'scores' => $this->scores(),
            ])
            ->assertRedirect(route('athletes.show', $this->athlete));

        $assessment = Assessment::query()->where('athlete_id', $this->athlete->id)->firstOrFail();

        $this->assertSame('final', $assessment->status->value);
        $this->assertNotNull($assessment->overall_score);
        $this->assertSame($coach->id, $assessment->assessed_by);
    }

    public function test_final_assessment_requires_all_manual_scores_via_http(): void
    {
        $coach = $this->athlete->coach;
        $speed = Indicator::where('code', 'speed')->firstOrFail();

        $this->actingAs($coach)
            ->from(route('assessments.create', $this->athlete))
            ->post(route('assessments.store', $this->athlete), [
                'period' => '2026-03',
                'status' => 'final',
                'scores' => [$speed->id => 4.4],
            ])
            ->assertSessionHasErrors('scores');

        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_duplicate_active_period_is_rejected_via_http(): void
    {
        $coach = $this->athlete->coach;
        $speed = Indicator::where('code', 'speed')->firstOrFail();

        $this->actingAs($coach)->post(route('assessments.store', $this->athlete), [
            'period' => '2026-03',
            'status' => 'draft',
            'scores' => [$speed->id => 4.4],
        ]);

        $this->actingAs($coach)
            ->from(route('assessments.create', $this->athlete))
            ->post(route('assessments.store', $this->athlete), [
                'period' => '2026-03',
                'status' => 'draft',
                'scores' => [$speed->id => 4.5],
            ])
            ->assertSessionHasErrors('period');

        $this->assertSame(1, Assessment::withTrashed()->count());
    }

    public function test_coach_can_finalize_draft_but_cannot_edit_final_assessment(): void
    {
        $coach = $this->athlete->coach;

        $this->actingAs($coach)->post(route('assessments.store', $this->athlete), [
            'period' => '2026-03',
            'phase' => 'competition',
            'status' => 'draft',
            'scores' => $this->scores(),
        ]);

        $assessment = Assessment::query()->where('athlete_id', $this->athlete->id)->firstOrFail();

        $this->actingAs($coach)
            ->from(route('athletes.show', $this->athlete))
            ->post(route('assessments.finalize', $assessment))
            ->assertSessionHasNoErrors();

        $this->assertSame('final', $assessment->fresh()->status->value);

        $this->actingAs($coach)
            ->put(route('assessments.update', $assessment), [
                'period' => '2026-03',
                'status' => 'final',
                'notes' => 'Coba ubah oleh pelatih',
                'scores' => $this->scores(['speed' => 3.8]),
            ])
            ->assertForbidden();

        $this->assertSame('Final Maret', $assessment->fresh()->notes ?? 'Final Maret');
        $this->assertNotSame('Coba ubah oleh pelatih', $assessment->fresh()->notes);
    }

    public function test_admin_can_edit_final_assessment(): void
    {
        $coach = $this->athlete->coach;
        $admin = $this->userWithRole('admin', $this->dojo);

        $this->actingAs($coach)->post(route('assessments.store', $this->athlete), [
            'period' => '2026-03',
            'phase' => 'competition',
            'status' => 'final',
            'notes' => 'Catatan awal',
            'scores' => $this->scores(),
        ]);

        $assessment = Assessment::query()->where('athlete_id', $this->athlete->id)->firstOrFail();
        $oldScore = (float) $assessment->overall_score;

        $this->actingAs($admin)
            ->put(route('assessments.update', $assessment), [
                'period' => '2026-03',
                'phase' => 'competition',
                'status' => 'final',
                'notes' => 'Diperbaiki admin',
                'scores' => $this->scores(['speed' => 3.6]),
            ])
            ->assertRedirect(route('athletes.show', $this->athlete));

        $assessment->refresh();

        $this->assertSame('Diperbaiki admin', $assessment->notes);
        $this->assertGreaterThan($oldScore, (float) $assessment->overall_score);
    }

    public function test_recreating_soft_deleted_assessment_restores_same_row_via_http(): void
    {
        $coach = $this->athlete->coach;
        $admin = $this->userWithRole('admin', $this->dojo);

        $this->actingAs($coach)->post(route('assessments.store', $this->athlete), [
            'period' => '2026-03',
            'status' => 'final',
            'scores' => $this->scores(),
        ]);

        $assessment = Assessment::query()->where('athlete_id', $this->athlete->id)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('assessments.destroy', $assessment))
            ->assertRedirect(route('athletes.show', $this->athlete));

        $this->assertSoftDeleted('assessments', ['id' => $assessment->id]);

        $this->actingAs($coach)->post(route('assessments.store', $this->athlete), [
            'period' => '2026-03',
            'status' => 'draft',
            'scores' => $this->scores(),
        ])->assertRedirect(route('athletes.show', $this->athlete));

        $restored = Assessment::withTrashed()->where('athlete_id', $this->athlete->id)->firstOrFail();

        $this->assertSame($assessment->id, $restored->id);
        $this->assertFalse($restored->trashed());
        $this->assertSame('draft', $restored->status->value);
        $this->assertSame(1, Assessment::withTrashed()->count());
    }

    public function test_coach_cannot_manage_assessment_of_other_coachs_athlete(): void
    {
        $otherCoach = $this->userWithRole('coach', $this->dojo);

        $this->actingAs($otherCoach)
            ->post(route('assessments.store', $this->athlete), [
                'period' => '2026-03',
                'status' => 'draft',
                'scores' => [],
            ])
            ->assertForbidden();
    }

    public function test_coach_gets_open_period_when_current_month_is_already_final(): void
    {
        $coach = $this->athlete->coach;
        $currentPeriod = now()->startOfMonth();

        Assessment::factory()->final()->create([
            'athlete_id' => $this->athlete->id,
            'assessed_by' => $coach->id,
            'period' => $currentPeriod->toDateString(),
        ]);

        $nextPeriod = $currentPeriod->copy()->addMonth();

        $this->actingAs($coach)
            ->get(route('assessments.create', $this->athlete))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assessments/Create')
                ->where('period', $nextPeriod->toDateString())
                ->where('period_notice', fn (string $notice) => str_contains($notice, 'sudah final') && str_contains($notice, 'hanya dapat diubah oleh admin')));

        $this->actingAs($coach)
            ->post(route('assessments.store', $this->athlete), [
                'period' => $nextPeriod->format('Y-m'),
                'phase' => 'competition',
                'status' => 'final',
                'scores' => $this->scores(),
            ])
            ->assertRedirect(route('athletes.show', $this->athlete));

        $created = Assessment::query()
            ->where('athlete_id', $this->athlete->id)
            ->whereDate('period', $nextPeriod->toDateString())
            ->firstOrFail();

        $this->assertSame('final', $created->status->value);
    }

    public function test_admin_still_redirected_to_edit_when_month_is_final(): void
    {
        $coach = $this->athlete->coach;
        $admin = $this->userWithRole('admin', $this->dojo);

        $assessment = Assessment::factory()->final()->create([
            'athlete_id' => $this->athlete->id,
            'assessed_by' => $coach->id,
            'period' => now()->startOfMonth()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('assessments.create', $this->athlete))
            ->assertRedirect(route('assessments.edit', $assessment));
    }

    public function test_coach_redirected_to_edit_when_existing_month_is_draft(): void
    {
        $coach = $this->athlete->coach;

        $assessment = Assessment::factory()->create([
            'athlete_id' => $this->athlete->id,
            'assessed_by' => $coach->id,
            'period' => now()->startOfMonth()->toDateString(),
            'status' => 'draft',
        ]);

        $this->actingAs($coach)
            ->get(route('assessments.create', $this->athlete))
            ->assertRedirect(route('assessments.edit', $assessment));
    }
}
