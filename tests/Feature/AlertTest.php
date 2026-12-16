<?php

namespace Tests\Feature;

use App\Enums\AlertType;
use App\Mail\NewAlertMail;
use App\Models\Alert;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use App\Services\AlertService;
use App\Services\TrainingLoadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    private AlertService $alerts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alerts = app(AlertService::class);
    }

    public function test_load_spike_alert_triggers_above_threshold_and_is_not_duplicated(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        foreach ([1, 2, 3, 4] as $weeksAgo) {
            $this->createLoad($athlete, $weekStart->copy()->subWeeks($weeksAgo)->toDateString(), 100, 4);
        }

        $this->createLoad($athlete, $weekStart->toDateString(), 100, 6);

        $created = $this->alerts->checkLoadSpike($athlete, $anchor, false);

        $this->assertSame(1, $created);
        $alert = Alert::query()->firstOrFail();
        $this->assertSame(AlertType::LoadSpike, $alert->type);
        $this->assertSame('load_spike:'.$weekStart->toDateString(), $alert->context['key']);
        $this->assertFalse($alert->context['baseline_missing']);

        $this->assertSame(0, $this->alerts->checkLoadSpike($athlete, $anchor, false));
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_new_load_below_absolute_threshold_does_not_trigger_alert(): void
    {
        $dojo = Dojo::factory()->create();
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $this->userWithRole('coach', $dojo)->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        $this->createLoad($athlete, $weekStart->toDateString(), 90, 10);

        $this->assertSame(0, $this->alerts->checkLoadSpike($athlete, $anchor, false));
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_new_load_at_absolute_threshold_triggers_warning_without_percentage(): void
    {
        $dojo = Dojo::factory()->create();
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $this->userWithRole('coach', $dojo)->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        $this->createLoad($athlete, $weekStart->toDateString(), 90, 10);
        $this->createLoad($athlete, $weekStart->toDateString(), 90, 10);

        $created = $this->alerts->checkLoadSpike($athlete, $anchor, false);

        $this->assertSame(1, $created);
        $alert = Alert::query()->firstOrFail();
        $this->assertSame(AlertType::LoadSpike, $alert->type);
        $this->assertSame('warning', $alert->severity->value);
        $this->assertTrue($alert->context['baseline_missing']);
        $this->assertNull($alert->context['increase_percent']);
        $this->assertSame(0, $alert->context['average_load']);
        $this->assertSame(1800, $alert->context['current_load']);
        $this->assertSame(1800, $alert->context['minimum_load']);
        $this->assertStringContainsString('tanpa baseline', $alert->message);
        $this->assertStringNotContainsString('%', $alert->message);

        $this->assertSame(0, $this->alerts->checkLoadSpike($athlete, $anchor, false));
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_load_spike_alert_not_triggered_within_threshold(): void
    {
        $dojo = Dojo::factory()->create();
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $this->userWithRole('coach', $dojo)->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        foreach ([1, 2, 3, 4] as $weeksAgo) {
            $this->createLoad($athlete, $weekStart->copy()->subWeeks($weeksAgo)->toDateString(), 100, 4);
        }

        // 25% di atas rata-rata (400), masih di bawah ambang 30%.
        $this->createLoad($athlete, $weekStart->toDateString(), 100, 5);

        $this->assertSame(0, $this->alerts->checkLoadSpike($athlete, $anchor, false));
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_score_decline_alert_triggers_for_two_consecutive_monthly_drops(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        foreach ([['2026-01-01', 85], ['2026-02-01', 75], ['2026-03-01', 60]] as [$period, $score]) {
            Assessment::factory()->final()->create([
                'athlete_id' => $athlete->id,
                'assessed_by' => $coach->id,
                'period' => $period,
                'overall_score' => $score,
            ]);
        }

        $created = $this->alerts->checkScoreDecline($athlete, false);

        $this->assertSame(1, $created);
        $alert = Alert::query()->where('type', AlertType::ScoreDecline->value)->firstOrFail();
        $this->assertSame('score_decline:overall:2026-03-01', $alert->context['key']);
        $this->assertSame('critical', $alert->severity->value);

        $this->assertSame(0, $this->alerts->checkScoreDecline($athlete, false));
    }

    public function test_score_decline_not_triggered_without_two_consecutive_drops(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        foreach ([['2026-01-01', 70], ['2026-02-01', 80], ['2026-03-01', 75]] as [$period, $score]) {
            Assessment::factory()->final()->create([
                'athlete_id' => $athlete->id,
                'assessed_by' => $coach->id,
                'period' => $period,
                'overall_score' => $score,
            ]);
        }

        $this->assertSame(0, $this->alerts->checkScoreDecline($athlete, false));
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_missing_assessment_alert_triggers_after_deadline_without_final_assessment(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $this->assertSame(0, $this->alerts->checkMissingAssessment($athlete, Carbon::parse('2026-03-20'), false));
        $this->assertDatabaseCount('alerts', 0);

        $this->assertSame(1, $this->alerts->checkMissingAssessment($athlete, Carbon::parse('2026-03-26'), false));
        $this->assertDatabaseHas('alerts', [
            'athlete_id' => $athlete->id,
            'type' => AlertType::MissingAssessment->value,
        ]);

        Assessment::factory()->final()->create([
            'athlete_id' => $athlete->id,
            'assessed_by' => $coach->id,
            'period' => '2026-03-01',
        ]);

        $this->assertSame(0, $this->alerts->checkMissingAssessment($athlete, Carbon::parse('2026-03-27'), false));
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_generate_all_creates_alerts_and_queues_email_to_admin_and_coach_only(): void
    {
        Mail::fake();

        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);

        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $created = $this->alerts->generateAll(Carbon::parse('2026-03-26'), true);

        $this->assertSame(1, $created);

        Mail::assertQueued(NewAlertMail::class, function (NewAlertMail $mail) use ($admin, $coach, $otherCoach): bool {
            return $mail->hasTo($admin->email)
                && $mail->hasTo($coach->email)
                && ! $mail->hasTo($otherCoach->email)
                && $mail->alert->athlete_id === $mail->athlete->id;
        });
    }

    public function test_coach_can_mark_own_athlete_alert_read_but_not_other_coach_alert(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $otherAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $otherCoach->id]);

        $alert = Alert::factory()->create(['athlete_id' => $athlete->id]);
        $otherAlert = Alert::factory()->create(['athlete_id' => $otherAthlete->id]);

        $this->actingAs($coach)
            ->patch(route('alerts.read', $alert))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($alert->fresh()->read_at);

        $this->actingAs($coach)
            ->patch(route('alerts.read', $otherAlert))
            ->assertForbidden();

        $this->assertNull($otherAlert->fresh()->read_at);
    }

    public function test_alert_check_command_generates_alerts(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $this->travelTo(Carbon::parse('2026-03-26 07:00:00'));

        $this->artisan('alerts:check')
            ->assertSuccessful();

        $this->assertDatabaseHas('alerts', [
            'athlete_id' => $athlete->id,
            'type' => AlertType::MissingAssessment->value,
        ]);
    }

    public function test_score_decline_ignores_assessments_after_date_anchor(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        foreach ([['2026-01-01', 85], ['2026-02-01', 75], ['2026-03-01', 60]] as [$period, $score]) {
            Assessment::factory()->final()->create([
                'athlete_id' => $athlete->id,
                'assessed_by' => $coach->id,
                'period' => $period,
                'overall_score' => $score,
            ]);
        }

        $this->assertSame(0, $this->alerts->checkScoreDecline($athlete, false, Carbon::parse('2026-02-20')));
        $this->assertSame(1, $this->alerts->checkScoreDecline($athlete, false, Carbon::parse('2026-03-20')));
    }

    public function test_alert_check_only_generates_alerts_for_actor_dojo(): void
    {
        Mail::fake();

        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $adminA = $this->userWithRole('admin', $dojoA);
        $coachA = $this->userWithRole('coach', $dojoA);
        $coachB = $this->userWithRole('coach', $dojoB);
        $athleteA = Athlete::factory()->create([
            'dojo_id' => $dojoA->id,
            'coach_id' => $coachA->id,
            'status' => 'active',
        ]);
        $athleteB = Athlete::factory()->create([
            'dojo_id' => $dojoB->id,
            'coach_id' => $coachB->id,
            'status' => 'active',
        ]);

        $this->travelTo(Carbon::parse('2026-03-26 07:00:00'));

        $this->actingAs($adminA)
            ->post(route('alerts.check'))
            ->assertRedirect();

        $this->assertDatabaseHas('alerts', [
            'athlete_id' => $athleteA->id,
            'type' => AlertType::MissingAssessment->value,
        ]);
        $this->assertDatabaseMissing('alerts', [
            'athlete_id' => $athleteB->id,
        ]);
    }

    public function test_alert_check_command_rejects_invalid_date_option(): void
    {
        $this->artisan('alerts:check', ['--date' => '2026-02-30'])
            ->assertExitCode(2);

        $this->artisan('alerts:check', ['--date' => '26-03-2026'])
            ->assertExitCode(2);

        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_load_metrics_use_rolling_windows_and_expose_coverage(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');

        foreach (['2026-02-20', '2026-02-27', '2026-03-06'] as $date) {
            $this->createLoad($athlete, $date, 100, 4);
        }

        foreach (['2026-03-13', '2026-03-16'] as $date) {
            $this->createLoad($athlete, $date, 100, 6);
        }

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-17',
            'duration_min' => 100,
        ]);
        SessionAttendance::create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => null,
        ]);

        $metrics = app(TrainingLoadService::class)->loadMetrics($athlete, $anchor);

        $this->assertSame('2026-03-12', $metrics['acute_start']);
        $this->assertSame('2026-02-12', $metrics['chronic_start']);
        $this->assertSame('2026-03-11', $metrics['chronic_end']);
        $this->assertSame(1200, $metrics['acute_load']);
        $this->assertSame(1200, $metrics['chronic_load']);
        $this->assertSame(300.0, (float) $metrics['chronic_weekly_load']);
        $this->assertSame(4.0, (float) $metrics['ratio']);
        $this->assertNotNull($metrics['monotony']);
        $this->assertNotNull($metrics['strain']);
        $this->assertSame(6, $metrics['present_sessions']);
        $this->assertSame(5, $metrics['sessions_with_rpe']);
        $this->assertSame(1, $metrics['missing_rpe_sessions']);
        $this->assertEqualsWithDelta(83.3, $metrics['rpe_coverage_percent'], 0.1);
    }

    public function test_load_series_and_weekly_rpe_coverage_expose_chart_data(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');

        $this->createLoad($athlete, '2026-02-20', 100, 4);
        $this->createLoad($athlete, '2026-03-16', 100, 4);
        $this->createLoad($athlete, '2026-03-17', 100, 5);

        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-18',
            'duration_min' => 100,
        ]);
        SessionAttendance::create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => null,
        ]);

        $service = app(TrainingLoadService::class);

        $series = $service->loadSeries($athlete, 7, $anchor);

        $this->assertCount(7, $series);
        $this->assertSame('2026-03-12', $series[0]['date']);
        $this->assertSame('2026-03-18', $series[6]['date']);
        $this->assertSame(900, $series[6]['acute_load']);
        $this->assertSame(100.0, (float) $series[6]['chronic_weekly_load']);
        $this->assertSame(9.0, (float) $series[6]['ratio']);

        $weeks = $service->weeklyLoads($athlete, 1, $anchor);

        $this->assertCount(1, $weeks);
        $this->assertSame(900, $weeks[0]['load']);
        $this->assertSame(3, $weeks[0]['sessions']);
        $this->assertSame(1, $weeks[0]['missing_rpe']);
        $this->assertEqualsWithDelta(66.7, $weeks[0]['rpe_coverage_percent'], 0.1);
    }

    public function test_athlete_threshold_override_triggers_alert_at_lower_increase(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
            'load_spike_threshold' => 0.20,
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        foreach ([1, 2, 3, 4] as $weeksAgo) {
            $this->createLoad($athlete, $weekStart->copy()->subWeeks($weeksAgo)->toDateString(), 100, 4);
        }

        $this->createLoad($athlete, $weekStart->toDateString(), 100, 5);

        $this->assertSame(1, $this->alerts->checkLoadSpike($athlete, $anchor, false));

        $alert = Alert::query()->firstOrFail();
        $this->assertSame('athlete', $alert->context['threshold_source']);
        $this->assertSame(20.0, (float) $alert->context['threshold_percent']);
    }

    public function test_athlete_minimum_load_override_controls_new_load_alert(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
            'load_spike_min_load' => 1000,
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $this->createLoad($athlete, $weekStart->toDateString(), 100, 12);

        $this->assertSame(1, $this->alerts->checkLoadSpike($athlete, $anchor, false));

        $alert = Alert::query()->firstOrFail();
        $this->assertTrue($alert->context['baseline_missing']);
        $this->assertSame(1000, $alert->context['minimum_load']);
    }

    public function test_active_injury_escalates_load_alert_and_is_included_in_context(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        foreach ([1, 2, 3, 4] as $weeksAgo) {
            $this->createLoad($athlete, $weekStart->copy()->subWeeks($weeksAgo)->toDateString(), 100, 4);
        }

        $this->createLoad($athlete, $weekStart->toDateString(), 100, 6);

        $athlete->events()->create([
            'type' => 'injury',
            'title' => 'Cedera pergelangan kaki',
            'start_date' => '2026-03-10',
            'end_date' => null,
        ]);

        $this->assertSame(1, $this->alerts->checkLoadSpike($athlete, $anchor, false));

        $alert = Alert::query()->firstOrFail();
        $this->assertSame('critical', $alert->severity->value);
        $this->assertSame('Cedera pergelangan kaki', $alert->context['active_injury']['title']);
        $this->assertStringContainsString('Catatan cedera aktif', $alert->message);
    }

    public function test_poor_wellness_escalates_load_alert_and_is_included_in_context(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'status' => 'active',
        ]);

        $anchor = Carbon::parse('2026-03-18');
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);

        foreach ([1, 2, 3, 4] as $weeksAgo) {
            $this->createLoad($athlete, $weekStart->copy()->subWeeks($weeksAgo)->toDateString(), 100, 4);
        }

        $this->createLoad($athlete, $weekStart->toDateString(), 100, 6);

        $athlete->wellnessLogs()->create([
            'log_date' => '2026-03-17',
            'sleep_hours' => 4.5,
            'sleep_quality' => 1,
            'fatigue' => 8,
        ]);

        $this->assertSame(1, $this->alerts->checkLoadSpike($athlete, $anchor, false));

        $alert = Alert::query()->firstOrFail();
        $this->assertSame('critical', $alert->severity->value);
        $this->assertTrue($alert->context['wellness_concern']);
        $this->assertSame(8, $alert->context['wellness']['fatigue']);
        $this->assertStringContainsString('kualitas tidur 1/5', $alert->message);
    }

    private function createLoad(Athlete $athlete, string $date, int $durationMin, int $rpe): void
    {
        $session = TrainingSession::factory()->create([
            'dojo_id' => $athlete->dojo_id,
            'coach_id' => $athlete->coach_id,
            'session_date' => $date,
            'duration_min' => $durationMin,
        ]);

        SessionAttendance::create([
            'training_session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'status' => 'present',
            'rpe' => $rpe,
        ]);
    }
}
