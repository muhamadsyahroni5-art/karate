<?php

namespace Tests\Feature;

use App\Enums\AssessmentPhase;
use App\Enums\AssessmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\Discipline;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use App\Services\AssessmentService;
use App\Services\AttendanceService;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssessmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private AssessmentService $service;

    private AttendanceService $attendance;

    private Dojo $dojo;

    private Athlete $athlete;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CoreSeeder::class);
        $this->service = app(AssessmentService::class);
        $this->attendance = app(AttendanceService::class);
        $this->dojo = Dojo::firstOrFail();
        $coach = $this->userWithRole('coach', $this->dojo);

        $this->athlete = Athlete::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'weight_kg' => 60,
            'discipline' => Discipline::Both->value,
            'status' => 'active',
        ]);
    }

    /**
     * @return array<int, float>
     */
    private function perfectMinusHalfScores(): array
    {
        $scores = [];

        foreach ($this->service->indicatorsForAthlete($this->athlete) as $indicator) {
            if ($indicator->input_type->value === 'computed') {
                continue;
            }

            $scores[$indicator->id] = match ($indicator->code) {
                'speed' => 4.4,        // M 15-18: worst 5.2, best 3.6 => 50
                'strength_power' => 47.5, // M 15-18: worst 30, best 65 => 50
                'endurance' => 13,     // worst 8, best 18 => 50
                'kihon' => 5.5,        // worst 1, best 10 => 50
                'mental' => 3,         // worst 1, best 5 => 50
                'kata' => 67.5,        // worst 40, best 95 => 50
                'kumite' => 60,        // worst 30, best 90 => 50
                'agility_flexibility' => 11.75, // worst 15, best 8.5 => 50
                default => 50,
            };
        }

        return $scores;
    }

    public function test_final_assessment_normalizes_scores_uses_computed_attendance_and_weighted_overall(): void
    {
        $coach = $this->athlete->coach;

        $this->createAttendance('2026-03-10', AttendanceStatus::Present);
        $this->createAttendance('2026-03-12', AttendanceStatus::Present);
        $this->createAttendance('2026-03-14', AttendanceStatus::Absent);

        $this->assertSame(66.67, $this->attendance->monthlyPercentage($this->athlete, Carbon::parse('2026-03-01')));

        $scores = $this->perfectMinusHalfScores();
        // Kirim nilai palsu untuk indikator computed; harus diabaikan.
        $computed = $this->service->indicatorsForAthlete($this->athlete)
            ->first(fn ($indicator) => $indicator->input_type->value === 'computed');
        $scores[$computed->id] = 100;

        $assessment = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-15',
            'phase' => AssessmentPhase::Competition->value,
            'status' => AssessmentStatus::Final->value,
            'notes' => 'Penilaian bulan Maret',
            'scores' => $scores,
        ], $coach);

        $this->assertSame(AssessmentStatus::Final, $assessment->status);
        $this->assertSame($coach->id, $assessment->assessed_by);
        $this->assertSame('2026-03-01', $assessment->period->toDateString());

        $indicatorCount = $this->service->indicatorsForAthlete($this->athlete)->count();
        $this->assertSame($indicatorCount, $assessment->scores()->count());

        $computedScore = $assessment->scores()->where('indicator_id', $computed->id)->firstOrFail();
        $this->assertSame('66.67', $computedScore->normalized_score);
        $this->assertNull($computedScore->norm_id);

        // 5 indikator manual bernilai 50 + kehadiran 66.67, semua bobot 1 => 58.33.
        $expected = round(((50 * 5) + 66.67) / 6, 2);
        $this->assertSame($expected, (float) $assessment->overall_score);
    }

    public function test_refresh_computed_scores_updates_attendance_and_final_overall(): void
    {
        $coach = $this->athlete->coach;

        $this->createAttendance('2026-03-10', AttendanceStatus::Present);
        $this->createAttendance('2026-03-12', AttendanceStatus::Present);
        $this->createAttendance('2026-03-14', AttendanceStatus::Absent);

        $assessment = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-01',
            'status' => AssessmentStatus::Final->value,
            'scores' => $this->perfectMinusHalfScores(),
        ], $coach);

        $attendanceIndicator = $this->service->indicatorsForAthlete($this->athlete)
            ->first(fn ($indicator) => $indicator->input_type->value === 'computed');

        $initialOverall = (float) $assessment->overall_score;

        $this->createAttendance('2026-03-16', AttendanceStatus::Present);

        $refreshed = $this->service->refreshComputedScores($assessment);

        $score = $refreshed->scores->firstWhere('indicator_id', $attendanceIndicator->id);
        $this->assertSame(75.0, (float) $score->raw_value);
        $this->assertSame(75.0, (float) $score->normalized_score);
        $this->assertSame(round(((50 * 5) + 75) / 6, 2), (float) $refreshed->overall_score);
        $this->assertNotSame($initialOverall, (float) $refreshed->overall_score);
    }

    public function test_draft_allows_partial_scores_and_has_no_overall_score(): void
    {
        $coach = $this->athlete->coach;
        $speed = $this->service->indicatorsForAthlete($this->athlete)->firstWhere('code', 'speed');

        $assessment = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-01',
            'status' => AssessmentStatus::Draft->value,
            'scores' => [$speed->id => 4.4],
        ], $coach);

        $this->assertSame(AssessmentStatus::Draft, $assessment->status);
        $this->assertNull($assessment->overall_score);
        $this->assertSame(50.0, (float) $assessment->scores()->where('indicator_id', $speed->id)->value('normalized_score'));
    }

    public function test_final_assessment_requires_all_manual_indicators(): void
    {
        $coach = $this->athlete->coach;

        try {
            $this->service->createForAthlete($this->athlete, [
                'period' => '2026-03-01',
                'status' => AssessmentStatus::Final->value,
                'scores' => [],
            ], $coach);

            $this->fail('Penilaian final parsial seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('scores', $exception->errors());
        }

        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_weighted_score_uses_indicator_weights(): void
    {
        $score = $this->service->computeWeighted([
            ['indicator_id' => 1, 'normalized_score' => 80],
            ['indicator_id' => 2, 'normalized_score' => 40],
        ], collect([1 => 3, 2 => 1]));

        $this->assertSame(70.0, $score);
    }

    public function test_creating_same_period_restores_soft_deleted_assessment_instead_of_duplicating(): void
    {
        $coach = $this->athlete->coach;
        $scores = $this->perfectMinusHalfScores();

        $assessment = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-01',
            'status' => AssessmentStatus::Final->value,
            'scores' => $scores,
        ], $coach);

        $assessment->delete();
        $this->assertSoftDeleted('assessments', ['id' => $assessment->id]);
        $this->assertSame(1, Assessment::withTrashed()->count());

        $restored = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-01',
            'status' => AssessmentStatus::Draft->value,
            'scores' => $scores,
        ], $coach);

        $this->assertSame($assessment->id, $restored->id);
        $this->assertFalse($restored->trashed());
        $this->assertSame(AssessmentStatus::Draft, $restored->status);
        $this->assertNull($restored->overall_score);
        $this->assertSame(1, Assessment::withTrashed()->count());
    }

    public function test_duplicate_active_assessment_for_same_period_is_rejected(): void
    {
        $coach = $this->athlete->coach;

        $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-01',
            'status' => AssessmentStatus::Draft->value,
        ], $coach);

        $this->expectException(ValidationException::class);

        $this->service->createForAthlete($this->athlete, [
            'period' => '2026-03-20',
            'status' => AssessmentStatus::Draft->value,
        ], $coach);
    }

    public function test_indicators_for_athlete_exclude_inactive_and_incompatible_discipline_indicators(): void
    {
        $codes = $this->service->indicatorsForAthlete($this->athlete)->pluck('code')->all();
        $this->assertContains('speed', $codes);
        $this->assertContains('attendance', $codes);

        Indicator::query()->where('code', 'speed')->update(['is_active' => false]);
        $this->assertNotContains('speed', $this->service->indicatorsForAthlete($this->athlete)->pluck('code')->all());

        $otherDojo = Dojo::factory()->create();
        $kataAthlete = Athlete::factory()->create([
            'dojo_id' => $otherDojo->id,
            'gender' => 'F',
            'birth_date' => '2010-01-01',
            'weight_kg' => 50,
            'discipline' => Discipline::Kata->value,
            'status' => 'active',
        ]);

        $kataCodes = $this->service->indicatorsForAthlete($kataAthlete)->pluck('code')->all();
        $this->assertContains('kata', $kataCodes);
        $this->assertNotContains('kumite', $kataCodes);

        Indicator::query()->where('code', 'kata')->update(['is_active' => false]);
        $this->assertNotContains('kata', $this->service->indicatorsForAthlete($kataAthlete)->pluck('code')->all());
    }

    public function test_updating_period_to_one_occupied_by_soft_deleted_assessment_replaces_it(): void
    {
        $coach = $this->athlete->coach;
        $speed = $this->service->indicatorsForAthlete($this->athlete)->firstWhere('code', 'speed');

        $january = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-01-01',
            'status' => AssessmentStatus::Draft->value,
            'scores' => [$speed->id => 4.4],
        ], $coach);

        $february = $this->service->createForAthlete($this->athlete, [
            'period' => '2026-02-01',
            'status' => AssessmentStatus::Draft->value,
            'scores' => [$speed->id => 4.5],
        ], $coach);

        $february->delete();

        $updated = $this->service->update($january, [
            'period' => '2026-02-01',
            'status' => AssessmentStatus::Draft->value,
            'scores' => [$speed->id => 4.6],
        ], $coach);

        $this->assertSame($january->id, $updated->id);
        $this->assertSame('2026-02-01', $updated->fresh()->period->toDateString());
        $this->assertDatabaseMissing('assessments', ['id' => $february->id]);
        $this->assertSame(1, Assessment::withTrashed()->count());
    }

    public function test_attendance_denominator_includes_unrecorded_scheduled_sessions_for_athlete_coach(): void
    {
        $coachId = $this->athlete->coach_id;

        $this->createAttendance('2026-03-10', AttendanceStatus::Present);
        $this->createAttendance('2026-03-12', AttendanceStatus::Absent);

        TrainingSession::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $coachId,
            'session_date' => '2026-03-14',
            'session_type' => 'kihon',
            'duration_min' => 90,
        ]);

        $otherCoach = $this->userWithRole('coach', $this->dojo);
        TrainingSession::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $otherCoach->id,
            'session_date' => '2026-03-16',
            'session_type' => 'kihon',
            'duration_min' => 90,
        ]);

        $otherDojo = Dojo::factory()->create();
        $foreignCoach = $this->userWithRole('coach', $otherDojo);
        TrainingSession::factory()->create([
            'dojo_id' => $otherDojo->id,
            'coach_id' => $foreignCoach->id,
            'session_date' => '2026-03-18',
            'session_type' => 'kihon',
            'duration_min' => 90,
        ]);

        $summary = $this->attendance->monthlySummary($this->athlete, Carbon::parse('2026-03-01'));

        $this->assertSame(3, $summary['total']);
        $this->assertSame(1, $summary['present']);
        $this->assertSame(1, $summary['absent']);
        $this->assertSame(33.33, $summary['percentage']);
        $this->assertSame(33.33, $this->attendance->monthlyPercentage($this->athlete, Carbon::parse('2026-03-01')));
    }

    private function createAttendance(string $date, AttendanceStatus $status): void
    {
        $session = TrainingSession::factory()->create([
            'dojo_id' => $this->dojo->id,
            'coach_id' => $this->athlete->coach_id,
            'session_date' => $date,
            'session_type' => 'kihon',
            'duration_min' => 90,
        ]);

        SessionAttendance::create([
            'training_session_id' => $session->id,
            'athlete_id' => $this->athlete->id,
            'status' => $status->value,
        ]);
    }
}
