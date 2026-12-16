<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrainingSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_coach_can_create_training_session(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);

        $this->actingAs($coach)
            ->post(route('training-sessions.store'), [
                'session_date' => '2026-03-10',
                'session_type' => 'kihon',
                'duration_min' => 90,
                'notes' => 'Latihan teknik dasar',
            ])
            ->assertSessionHasNoErrors();

        $session = TrainingSession::query()->firstOrFail();

        $this->assertSame($dojo->id, $session->dojo_id);
        $this->assertSame($coach->id, $session->coach_id);
        $this->assertSame('2026-03-10', $session->session_date->toDateString());
        $this->assertSame(90, $session->duration_min);
    }

    public function test_training_session_validation_rejects_invalid_duration_and_type(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);

        $this->actingAs($coach)
            ->from(route('training-sessions.create'))
            ->post(route('training-sessions.store'), [
                'session_date' => '',
                'session_type' => 'tidak-ada',
                'duration_min' => 5,
            ])
            ->assertSessionHasErrors(['session_date', 'session_type', 'duration_min']);

        $this->assertDatabaseCount('training_sessions', 0);
    }

    public function test_coach_can_record_attendance_and_rpe_which_computes_srpe_load(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $present = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $absent = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $present->id, 'status' => 'present', 'rpe' => 7],
                    ['athlete_id' => $absent->id, 'status' => 'absent', 'rpe' => null],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_attendances', [
            'training_session_id' => $session->id,
            'athlete_id' => $present->id,
            'status' => 'present',
            'rpe' => 7,
            'srpe_load' => 630,
        ]);

        $this->assertDatabaseHas('session_attendances', [
            'training_session_id' => $session->id,
            'athlete_id' => $absent->id,
            'status' => 'absent',
            'rpe' => null,
            'srpe_load' => null,
        ]);
    }

    public function test_attendance_rejects_rpe_out_of_range_and_athlete_from_other_dojo(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $foreignAthlete = Athlete::factory()->create(['dojo_id' => $otherDojo->id]);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $athlete->id, 'status' => 'present', 'rpe' => 11],
                ],
            ])
            ->assertSessionHasErrors('attendances.0.rpe');

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $foreignAthlete->id, 'status' => 'present', 'rpe' => 5],
                ],
            ])
            ->assertSessionHasErrors('attendances.0.athlete_id');

        $this->assertDatabaseCount('session_attendances', 0);
    }

    public function test_athlete_can_update_own_rpe_but_not_others(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $otherAthleteUser = $this->userWithRole('athlete', $dojo);

        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'user_id' => $athleteUser->id,
        ]);
        $otherAthlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'user_id' => $otherAthleteUser->id,
        ]);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'start_time' => '18:00',
            'duration_min' => 90,
        ]);

        $this->travelTo(Carbon::parse('2026-03-10 20:00:00'));

        $ownAttendance = SessionAttendance::factory()->create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => 5,
        ]);
        $otherAttendance = SessionAttendance::factory()->create([
            'training_session_id' => $session->id,
            'athlete_id' => $otherAthlete->id,
            'status' => 'present',
            'rpe' => 5,
        ]);

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $ownAttendance), ['rpe' => 8])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $ownAttendance->fresh()->rpe);
        $this->assertSame(720, $ownAttendance->fresh()->srpe_load);
        $this->assertSame('athlete', $ownAttendance->fresh()->rpe_source->value);

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $ownAttendance), ['rpe' => 11])
            ->assertSessionHasErrors('rpe');

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $otherAttendance), ['rpe' => 8])
            ->assertForbidden();
    }

    public function test_coach_cannot_manage_session_of_other_dojo(): void
    {
        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $coachA = $this->userWithRole('coach', $dojoA);
        $coachB = $this->userWithRole('coach', $dojoB);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojoA->id,
            'coach_id' => $coachA->id,
        ]);

        $this->actingAs($coachB)
            ->get(route('training-sessions.show', $session))
            ->assertForbidden();
    }

    public function test_training_session_index_and_show_render_for_coach(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
        ]);
        Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);

        $this->actingAs($coach)
            ->get(route('training-sessions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('TrainingSessions/Index'));

        $this->actingAs($coach)
            ->get(route('training-sessions.show', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TrainingSessions/Show')
                ->where('can.manage', true)
                ->has('rows', 1));
    }

    public function test_training_session_store_ignores_overposted_dojo_id(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);

        $this->actingAs($coach)
            ->post(route('training-sessions.store'), [
                'session_date' => '2026-03-10',
                'session_type' => 'kihon',
                'duration_min' => 90,
                'dojo_id' => $otherDojo->id,
            ])
            ->assertSessionHasNoErrors();

        $session = TrainingSession::query()->firstOrFail();
        $this->assertSame($dojo->id, $session->dojo_id);
    }

    public function test_non_present_attendance_clears_rpe_and_srpe_load(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $athlete->id, 'status' => 'present', 'rpe' => 7],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_attendances', [
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'rpe' => 7,
            'srpe_load' => 630,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $athlete->id, 'status' => 'absent', 'rpe' => 9],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_attendances', [
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'absent',
            'rpe' => null,
            'srpe_load' => null,
        ]);
    }

    public function test_updating_session_duration_recomputes_existing_srpe_loads(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $attendance = SessionAttendance::factory()->create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => 7,
        ]);
        $this->assertSame(630, $attendance->fresh()->srpe_load);

        $this->actingAs($coach)
            ->put(route('training-sessions.update', $session), [
                'session_date' => '2026-03-10',
                'session_type' => 'kihon',
                'duration_min' => 60,
            ])
            ->assertRedirect(route('training-sessions.show', $session));

        $this->assertSame(420, $attendance->fresh()->srpe_load);
    }

    public function test_global_admin_update_validates_coach_against_selected_dojo(): void
    {
        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $globalAdmin = $this->userWithRole('admin');
        $coachA = $this->userWithRole('coach', $dojoA);
        $coachB = $this->userWithRole('coach', $dojoB);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojoA->id,
            'coach_id' => $coachA->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($globalAdmin)
            ->from(route('training-sessions.edit', $session))
            ->put(route('training-sessions.update', $session), [
                'session_date' => '2026-03-10',
                'session_type' => 'kihon',
                'duration_min' => 90,
                'dojo_id' => $dojoB->id,
                'coach_id' => $coachA->id,
            ])
            ->assertSessionHasErrors('coach_id');

        $this->assertSame($dojoA->id, $session->fresh()->dojo_id);

        $this->actingAs($globalAdmin)
            ->put(route('training-sessions.update', $session), [
                'session_date' => '2026-03-10',
                'session_type' => 'kihon',
                'duration_min' => 90,
                'dojo_id' => $dojoB->id,
                'coach_id' => $coachB->id,
            ])
            ->assertRedirect(route('training-sessions.show', $session));

        $session->refresh();
        $this->assertSame($dojoB->id, $session->dojo_id);
        $this->assertSame($coachB->id, $session->coach_id);
    }

    public function test_attendance_and_session_changes_refresh_assessment_computed_scores(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'discipline' => 'both',
            'status' => 'active',
        ]);
        $attendanceIndicator = Indicator::query()->where('code', 'attendance')->firstOrFail();
        $assessment = Assessment::factory()->final()->create([
            'athlete_id' => $athlete->id,
            'assessed_by' => $coach->id,
            'period' => '2026-03-01',
        ]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $athlete->id, 'status' => 'present', 'rpe' => 7],
                ],
            ])
            ->assertSessionHasNoErrors();

        $score = $assessment->scores()->where('indicator_id', $attendanceIndicator->id)->firstOrFail();
        $this->assertSame(100.0, (float) $score->normalized_score);

        $this->actingAs($coach)
            ->delete(route('training-sessions.destroy', $session))
            ->assertRedirect(route('training-sessions.index'));

        $score->refresh();
        $this->assertSame(0.0, (float) $score->normalized_score);
    }

    public function test_session_start_time_defines_athlete_rpe_reporting_window(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'user_id' => $athleteUser->id,
        ]);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'start_time' => '18:00',
            'duration_min' => 90,
        ]);
        $attendance = SessionAttendance::factory()->create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => null,
        ]);

        $this->travelTo(Carbon::parse('2026-03-10 19:00:00'));

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $attendance), ['rpe' => 7])
            ->assertSessionHasErrors('rpe');

        $this->travelTo(Carbon::parse('2026-03-10 20:00:00'));

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $attendance), ['rpe' => 7])
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $attendance->fresh()->rpe);
        $this->assertSame('athlete', $attendance->fresh()->rpe_source->value);
        $this->assertNotNull($attendance->fresh()->rpe_reported_at);

        $this->travelTo(Carbon::parse('2026-03-12 09:00:00'));

        $this->actingAs($athleteUser)
            ->patch(route('attendances.rpe.update', $attendance), ['rpe' => 9])
            ->assertSessionHasErrors('rpe');

        $this->assertSame(7, $attendance->fresh()->rpe);
    }

    public function test_staff_rpe_entry_is_recorded_with_staff_source(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
            'duration_min' => 90,
        ]);

        $this->actingAs($coach)
            ->post(route('training-sessions.attendance.update', $session), [
                'attendances' => [
                    ['athlete_id' => $athlete->id, 'status' => 'present', 'rpe' => 6],
                ],
            ])
            ->assertSessionHasNoErrors();

        $attendance = SessionAttendance::query()->firstOrFail();

        $this->assertSame('staff', $attendance->rpe_source->value);
        $this->assertNotNull($attendance->rpe_reported_at);
    }

    public function test_training_session_accepts_start_time_and_rejects_invalid_format(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);

        $this->actingAs($coach)
            ->post(route('training-sessions.store'), [
                'session_date' => '2026-03-10',
                'start_time' => '18:00',
                'session_type' => 'kihon',
                'duration_min' => 90,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('training_sessions', [
            'dojo_id' => $dojo->id,
            'start_time' => '18:00',
        ]);

        $this->actingAs($coach)
            ->from(route('training-sessions.create'))
            ->post(route('training-sessions.store'), [
                'session_date' => '2026-03-11',
                'start_time' => '25:99',
                'session_type' => 'kihon',
                'duration_min' => 90,
            ])
            ->assertSessionHasErrors('start_time');
    }
}
