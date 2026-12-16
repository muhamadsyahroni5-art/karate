<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\CoachNote;
use App\Models\Dojo;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_athlete_and_parent_cannot_access_athlete_management_index(): void
    {
        $dojo = Dojo::factory()->create();
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $this->actingAs($athleteUser)->get(route('athletes.index'))->assertForbidden();
        $this->actingAs($parent)->get(route('athletes.index'))->assertForbidden();
    }

    public function test_coach_cannot_access_other_coachs_athlete(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);
        $otherAthlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $otherCoach->id,
        ]);

        $this->actingAs($coach)
            ->get(route('athletes.show', $otherAthlete))
            ->assertForbidden();

        $this->actingAs($coach)
            ->get(route('athletes.edit', $otherAthlete))
            ->assertForbidden();
    }

    public function test_admin_cannot_access_athlete_from_other_dojo(): void
    {
        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $adminA = $this->userWithRole('admin', $dojoA);
        $athleteB = Athlete::factory()->create(['dojo_id' => $dojoB->id]);

        $this->actingAs($adminA)
            ->get(route('athletes.show', $athleteB))
            ->assertForbidden();

        $this->actingAs($adminA)
            ->get(route('athletes.edit', $athleteB))
            ->assertForbidden();
    }

    public function test_athlete_can_view_own_profile_but_not_others(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();

        $athleteUser = $this->userWithRole('athlete', $dojo);
        $ownAthlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'user_id' => $athleteUser->id,
            'coach_id' => $this->userWithRole('coach', $dojo)->id,
        ]);

        $otherAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id]);

        $this->actingAs($athleteUser)
            ->get(route('athletes.show', $ownAthlete))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Athletes/Show'));

        $this->actingAs($athleteUser)
            ->get(route('athletes.show', $otherAthlete))
            ->assertForbidden();
    }

    public function test_parent_can_view_child_and_private_notes_are_hidden(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $child = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
        ]);

        AthleteGuardian::factory()->create([
            'athlete_id' => $child->id,
            'user_id' => $parent->id,
            'relationship' => 'Ibu',
        ]);

        $otherAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id]);

        CoachNote::factory()->create([
            'athlete_id' => $child->id,
            'author_id' => $coach->id,
            'body' => 'Catatan privat rahasia.',
            'is_shared' => false,
        ]);

        CoachNote::factory()->shared()->create([
            'athlete_id' => $child->id,
            'author_id' => $coach->id,
            'body' => 'Catatan untuk orang tua.',
            'is_shared' => true,
        ]);

        $this->actingAs($parent)
            ->get(route('athletes.show', $child))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Athletes/Show')
                ->has('notes', 1)
                ->where('notes.0.body', 'Catatan untuk orang tua.'));

        $this->actingAs($parent)
            ->get(route('athletes.show', $otherAthlete))
            ->assertForbidden();

        $this->actingAs($parent)
            ->post(route('notes.store', $child), [
                'body' => 'Orang tua mencoba menulis catatan.',
            ])
            ->assertForbidden();
    }

    public function test_draft_assessments_are_hidden_from_athlete_and_parent(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $child = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
        ]);

        AthleteGuardian::factory()->create([
            'athlete_id' => $child->id,
            'user_id' => $parent->id,
        ]);

        Assessment::factory()->create([
            'athlete_id' => $child->id,
            'assessed_by' => $coach->id,
            'period' => now()->startOfMonth()->subMonth()->toDateString(),
            'status' => 'draft',
        ]);

        Assessment::factory()->final()->create([
            'athlete_id' => $child->id,
            'assessed_by' => $coach->id,
            'period' => now()->startOfMonth()->toDateString(),
        ]);

        $this->actingAs($parent)
            ->get(route('athletes.show', $child))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('assessments', 1)
                ->where('assessments.0.status', 'final'));
    }

    public function test_non_admin_cannot_access_admin_resource_pages(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athleteUser = $this->userWithRole('athlete', $dojo);

        foreach (['indicators.index', 'radar-profiles.index', 'users.index', 'dojos.index'] as $routeName) {
            $this->actingAs($coach)->get(route($routeName))->assertForbidden();
            $this->actingAs($athleteUser)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_alerts_page_is_forbidden_for_athlete_and_parent(): void
    {
        $dojo = Dojo::factory()->create();
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $this->actingAs($athleteUser)->get(route('alerts.index'))->assertForbidden();
        $this->actingAs($parent)->get(route('alerts.index'))->assertForbidden();
    }

    public function test_athlete_can_only_record_own_wellness_and_rpe(): void
    {
        $dojo = Dojo::factory()->create();
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $own = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'user_id' => $athleteUser->id,
        ]);
        $other = Athlete::factory()->create(['dojo_id' => $dojo->id]);

        $this->actingAs($athleteUser)
            ->post(route('wellness.store', $own), [
                'log_date' => now()->toDateString(),
                'sleep_hours' => 7.5,
                'sleep_quality' => 4,
                'fatigue' => 3,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wellness_logs', ['athlete_id' => $own->id]);

        $this->actingAs($athleteUser)
            ->post(route('wellness.store', $other), [
                'log_date' => now()->toDateString(),
                'sleep_quality' => 4,
                'fatigue' => 3,
            ])
            ->assertForbidden();
    }

    public function test_super_admin_without_dojo_sees_all_alerts(): void
    {
        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $superAdmin = $this->userWithRole('admin');
        $coachA = $this->userWithRole('coach', $dojoA);

        $athleteA = Athlete::factory()->create(['dojo_id' => $dojoA->id, 'coach_id' => $coachA->id]);
        $athleteB = Athlete::factory()->create(['dojo_id' => $dojoB->id]);

        Alert::factory()->create(['athlete_id' => $athleteA->id]);
        Alert::factory()->create(['athlete_id' => $athleteB->id]);

        $this->actingAs($superAdmin)
            ->get(route('alerts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('alerts.data', 2));

        $this->actingAs($coachA)
            ->get(route('alerts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('alerts.data', 1));
    }

    public function test_parent_can_record_consent_for_minor_child(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $child = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'birth_date' => now()->subYears(12)->toDateString(),
        ]);

        $guardian = AthleteGuardian::factory()->create([
            'athlete_id' => $child->id,
            'user_id' => $parent->id,
            'relationship' => 'Ibu',
        ]);

        $this->actingAs($parent)
            ->get(route('athletes.show', $child))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('athlete.is_minor', true)
                ->where('athlete.has_guardian_consent', false)
                ->where('permissions.can_give_consent', true));

        $this->actingAs($parent)
            ->post(route('athletes.consent', $child))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($guardian->fresh()->consent_given_at);

        $this->actingAs($parent)
            ->get(route('athletes.show', $child))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('athlete.has_guardian_consent', true)
                ->where('permissions.can_give_consent', false)
                ->where('athlete.guardians.0.has_consent', true));
    }

    public function test_consent_is_forbidden_for_non_guardian_staff_and_adult_athlete(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $parent = $this->userWithRole('parent', $dojo);
        $guardianParent = $this->userWithRole('parent', $dojo);

        $minor = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'birth_date' => now()->subYears(12)->toDateString(),
        ]);

        AthleteGuardian::factory()->create([
            'athlete_id' => $minor->id,
            'user_id' => $guardianParent->id,
            'relationship' => 'Ayah',
        ]);

        $adult = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'birth_date' => now()->subYears(25)->toDateString(),
        ]);

        AthleteGuardian::factory()->create([
            'athlete_id' => $adult->id,
            'user_id' => $guardianParent->id,
            'relationship' => 'Ayah',
        ]);

        $this->actingAs($parent)->post(route('athletes.consent', $minor))->assertForbidden();
        $this->actingAs($coach)->post(route('athletes.consent', $minor))->assertForbidden();
        $this->actingAs($guardianParent)->post(route('athletes.consent', $adult))->assertForbidden();
    }
}
