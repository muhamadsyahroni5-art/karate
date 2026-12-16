<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\RadarProfile;
use App\Models\TrainingSession;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DojoIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<array{indicator_id: int, axis_label: string}>
     */
    private function axes(): array
    {
        return Indicator::query()
            ->active()
            ->limit(6)
            ->get()
            ->map(fn (Indicator $indicator) => [
                'indicator_id' => $indicator->id,
                'axis_label' => $indicator->name,
            ])
            ->values()
            ->all();
    }

    public function test_radar_profile_dojo_is_forced_and_foreign_profiles_are_forbidden(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $axes = $this->axes();

        $this->actingAs($admin)
            ->post(route('radar-profiles.store'), [
                'name' => 'Profil Baru',
                'discipline' => 'both',
                'is_default' => false,
                'dojo_id' => $otherDojo->id,
                'axes' => $axes,
            ])
            ->assertRedirect(route('radar-profiles.index'));

        $profile = RadarProfile::query()->where('name', 'Profil Baru')->firstOrFail();
        $this->assertSame($dojo->id, $profile->dojo_id);

        $foreignProfile = RadarProfile::factory()->create(['dojo_id' => $otherDojo->id]);

        $this->actingAs($admin)
            ->get(route('radar-profiles.edit', $foreignProfile))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('radar-profiles.update', $foreignProfile), [
                'name' => 'Diubah',
                'discipline' => 'both',
                'is_default' => false,
                'axes' => $axes,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('radar-profiles.destroy', $foreignProfile))
            ->assertForbidden();

        $this->assertDatabaseHas('radar_profiles', [
            'id' => $foreignProfile->id,
            'name' => $foreignProfile->name,
            'dojo_id' => $otherDojo->id,
        ]);
    }

    public function test_only_global_admin_can_create_dojo_and_related_dojo_cannot_be_deleted(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);

        $this->actingAs($admin)->get(route('dojos.create'))->assertForbidden();
        $this->actingAs($admin)
            ->post(route('dojos.store'), ['name' => 'Dojo Terlarang'])
            ->assertForbidden();
        $this->assertDatabaseMissing('dojos', ['name' => 'Dojo Terlarang']);

        $globalAdmin = $this->userWithRole('admin');

        $this->actingAs($globalAdmin)
            ->get(route('dojos.create'))
            ->assertOk();

        $this->actingAs($globalAdmin)
            ->post(route('dojos.store'), ['name' => 'Dojo Baru', 'city' => 'Bandung'])
            ->assertRedirect(route('dojos.index'));

        $newDojo = Dojo::query()->where('name', 'Dojo Baru')->firstOrFail();

        $this->actingAs($globalAdmin)
            ->delete(route('dojos.destroy', $newDojo))
            ->assertRedirect(route('dojos.index'));
        $this->assertDatabaseMissing('dojos', ['id' => $newDojo->id]);

        Athlete::factory()->create(['dojo_id' => $dojo->id]);

        $this->actingAs($globalAdmin)
            ->from(route('dojos.index'))
            ->delete(route('dojos.destroy', $dojo))
            ->assertRedirect(route('dojos.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('dojos', ['id' => $dojo->id]);
    }

    public function test_note_rejects_training_session_from_other_dojo(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $foreignSession = TrainingSession::factory()->create([
            'dojo_id' => $otherDojo->id,
            'coach_id' => $this->userWithRole('coach', $otherDojo)->id,
        ]);

        $this->actingAs($coach)
            ->from(route('athletes.show', $athlete))
            ->post(route('notes.store', $athlete), [
                'body' => 'Catatan lintas dojo.',
                'training_session_id' => $foreignSession->id,
            ])
            ->assertSessionHasErrors('training_session_id');

        $this->assertDatabaseCount('coach_notes', 0);
    }

    public function test_coach_cannot_record_attendance_for_another_coachs_athlete(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);
        $ownAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $otherAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $otherCoach->id]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->from(route('training-sessions.show', $session))
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $ownAthlete->id, 'status' => 'present', 'rpe' => 6],
                    ['athlete_id' => $otherAthlete->id, 'status' => 'present', 'rpe' => 6],
                ],
            ])
            ->assertSessionHasErrors('attendances.1.athlete_id');

        $this->assertDatabaseCount('session_attendances', 0);
    }
}
