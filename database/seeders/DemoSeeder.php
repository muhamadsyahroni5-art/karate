<?php

namespace Database\Seeders;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Enums\AssessmentPhase;
use App\Enums\AssessmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\EventType;
use App\Enums\InputType;
use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\Athlete;
use App\Models\AthleteEvent;
use App\Models\AthleteGuardian;
use App\Models\AthleteTarget;
use App\Models\CoachNote;
use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WellnessLog;
use App\Services\AlertService;
use App\Services\AssessmentService;
use App\Services\NormalizationService;
use App\Services\ReportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CoreSeeder::class,
        ]);

        $dojo = Dojo::query()->orderBy('id')->firstOrFail();
        $dojo2 = Dojo::firstOrCreate(
            ['name' => 'Dojo Karate Bandung'],
            ['city' => 'Bandung'],
        );

        $admin = $this->makeUser('Admin Dojo', 'admin@karate.test', $dojo, UserRole::Admin);
        $coach = $this->makeUser('Pelatih Budi', 'pelatih@karate.test', $dojo, UserRole::Coach);
        $coach2 = $this->makeUser('Pelatih Sari', 'pelatih2@karate.test', $dojo, UserRole::Coach);
        $athleteUser = $this->makeUser('Raka Pratama', 'atlet@karate.test', $dojo, UserRole::Athlete);
        $parent = $this->makeUser('Bapak Pratama', 'ortu@karate.test', $dojo, UserRole::Parent);
        $this->makeUser('Admin Bandung', 'admin.bandung@karate.test', $dojo2, UserRole::Admin);

        $athleteDefinitions = [
            ['Raka Pratama', '2008-04-12', 'M', 61.5, 'Cokelat', 'kumite', $athleteUser->id, $coach->id],
            ['Nadia Putri', '2009-09-03', 'F', 50.2, 'Biru', 'kata', null, $coach->id],
            ['Dimas Saputra', '2007-01-21', 'M', 68.0, 'Hitam', 'kumite', null, $coach->id],
            ['Alya Rahma', '2010-06-15', 'F', 46.8, 'Hijau', 'kata', null, $coach2->id],
            ['Bagas Wicaksono', '2011-11-08', 'M', 42.4, 'Kuning', 'both', null, $coach2->id],
            ['Citra Lestari', '2008-12-30', 'F', 53.1, 'Cokelat', 'both', null, $coach->id],
            ['Fajar Nugroho', '2009-07-19', 'M', 63.7, 'Biru', 'kata', null, $coach2->id],
            ['Gita Maharani', '2010-02-25', 'F', 48.5, 'Hijau', 'kumite', null, $coach->id],
            ['Hendra Wijaya', '2006-08-05', 'M', 72.3, 'Hitam', 'kumite', null, $coach2->id],
            ['Intan Permata', '2011-03-14', 'F', 44.0, 'Putih', 'kata', null, $coach2->id],
        ];

        $statuses = ['active', 'active', 'active', 'active', 'active', 'active', 'active', 'injured', 'inactive', 'active'];

        $athletes = collect();
        foreach ($athleteDefinitions as $index => $definition) {
            [$fullName, $birthDate, $gender, $weight, $belt, $discipline, $userId, $coachId] = $definition;

            $athletes->push(Athlete::create([
                'dojo_id' => $dojo->id,
                'user_id' => $userId,
                'coach_id' => $coachId,
                'full_name' => $fullName,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'weight_kg' => $weight,
                'belt_rank' => $belt,
                'discipline' => $discipline,
                'status' => $statuses[$index] ?? 'active',
            ]));
        }

        AthleteGuardian::updateOrCreate(
            ['athlete_id' => $athletes[0]->id, 'user_id' => $parent->id],
            ['relationship' => 'Ayah'],
        );

        $target = $athletes[0];

        $this->seedTraining($dojo, $coach, $athletes, $target);

        $this->seedTargets($athletes);

        $this->seedAssessments($dojo, $coach, $athletes, $target);

        $this->seedEventsNotesWellness($dojo, $coach, $athletes, $target);

        $this->seedAlerts($athletes, $target);

        $this->seedReport($target);

        // Pastikan cache peran Spatie bersih setelah seeding.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeUser(string $name, string $email, Dojo $dojo, UserRole $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'dojo_id' => $dojo->id,
                'name' => $name,
                'phone' => '0812'.fake()->numerify('########'),
                'password' => Hash::make('password'),
            ],
        );

        $user->syncRoles([$role->value]);

        return $user;
    }

    /**
     * @param  Collection<int, Athlete>  $athletes
     */
    private function seedTraining(Dojo $dojo, User $coach, $athletes, Athlete $target): void
    {
        $currentWeekStart = now()->copy()->startOfWeek(Carbon::MONDAY);
        $sessionTypes = ['kihon', 'kata', 'kumite', 'conditioning', 'physical'];
        $sessionCounter = 0;

        for ($weeksAgo = 23; $weeksAgo >= 0; $weeksAgo--) {
            $weekStart = $currentWeekStart->copy()->subWeeks($weeksAgo);
            $isCurrentWeek = $weeksAgo === 0;

            foreach ([0, 2] as $dayOffset) {
                $date = $weekStart->copy()->addDays($dayOffset);

                if ($date->greaterThan(now()->endOfDay())) {
                    continue;
                }

                $type = $sessionTypes[$sessionCounter % count($sessionTypes)];
                $duration = 90;

                $session = TrainingSession::create([
                    'dojo_id' => $dojo->id,
                    'coach_id' => $coach->id,
                    'session_date' => $date->toDateString(),
                    'session_type' => $type,
                    'duration_min' => $duration,
                    'notes' => 'Sesi latihan '.$type.' rutin.',
                ]);

                foreach ($athletes as $athleteIndex => $athlete) {
                    if ($athlete->status === 'inactive') {
                        continue;
                    }

                    $pattern = ($sessionCounter + $athleteIndex) % 10;
                    $status = match (true) {
                        $athlete->status === 'injured' && $pattern < 6 => AttendanceStatus::Injured,
                        $pattern === 7 => AttendanceStatus::Absent,
                        $pattern === 8 => AttendanceStatus::Excused,
                        default => AttendanceStatus::Present,
                    };

                    $rpe = null;
                    if ($status === AttendanceStatus::Present) {
                        $baseRpe = $athlete->id === $target->id ? 6 : 5 + ($athleteIndex % 3);
                        $rpe = $isCurrentWeek ? $baseRpe + 1 : $baseRpe;
                        $rpe = max(1, min(10, $rpe));
                    }

                    SessionAttendance::create([
                        'training_session_id' => $session->id,
                        'athlete_id' => $athlete->id,
                        'status' => $status->value,
                        'rpe' => $rpe,
                        'srpe_load' => $rpe !== null ? $duration * $rpe : null,
                    ]);
                }

                $sessionCounter++;
            }

            if ($isCurrentWeek) {
                // Tambahan sesi intensitas tinggi bagi atlet target untuk memicu
                // peringatan lonjakan beban latihan (load spike).
                foreach ([1, 2] as $extraDay) {
                    $date = $weekStart->copy()->addDays($extraDay);

                    if ($date->greaterThan(now()->endOfDay())) {
                        continue;
                    }

                    $session = TrainingSession::create([
                        'dojo_id' => $dojo->id,
                        'coach_id' => $coach->id,
                        'session_date' => $date->toDateString(),
                        'session_type' => 'kumite',
                        'duration_min' => 120,
                        'notes' => 'Sesi tambahan intensitas tinggi menjelang kejuaraan.',
                    ]);

                    SessionAttendance::create([
                        'training_session_id' => $session->id,
                        'athlete_id' => $target->id,
                        'status' => AttendanceStatus::Present->value,
                        'rpe' => 10,
                        'srpe_load' => 1200,
                    ]);
                }
            }
        }
    }

    /**
     * @param  Collection<int, Athlete>  $athletes
     */
    private function seedTargets($athletes): void
    {
        $validFrom = now()->copy()->subMonths(5)->startOfMonth()->toDateString();

        foreach ($athletes as $athlete) {
            $indicators = app(AssessmentService::class)->indicatorsForAthlete($athlete);

            foreach ($indicators as $indicator) {
                if ($indicator->input_type === InputType::Computed) {
                    continue;
                }

                AthleteTarget::updateOrCreate(
                    [
                        'athlete_id' => $athlete->id,
                        'indicator_id' => $indicator->id,
                        'valid_from' => $validFrom,
                    ],
                    [
                        'valid_until' => null,
                        'target_score' => 82,
                    ],
                );
            }
        }
    }

    /**
     * @param  Collection<int, Athlete>  $athletes
     */
    private function seedAssessments(Dojo $dojo, User $coach, $athletes, Athlete $target): void
    {
        /** @var AssessmentService $service */
        $service = app(AssessmentService::class);
        /** @var NormalizationService $normalization */
        $normalization = app(NormalizationService::class);

        $currentPeriod = now()->copy()->startOfMonth();

        foreach ($athletes as $athleteIndex => $athlete) {
            $indicators = $service->indicatorsForAthlete($athlete);
            $phaseCycle = [
                AssessmentPhase::GeneralPrep,
                AssessmentPhase::SpecificPrep,
                AssessmentPhase::Competition,
                AssessmentPhase::Competition,
                AssessmentPhase::Recovery,
                AssessmentPhase::SpecificPrep,
            ];

            $isTarget = $athlete->id === $target->id;
            $skipCurrentMonth = $athleteIndex === 7;
            $draftCurrentMonth = $athleteIndex === 6;

            for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
                $period = $currentPeriod->copy()->subMonths($monthOffset);

                if ($monthOffset === 0 && $skipCurrentMonth) {
                    continue;
                }

                if ($monthOffset === 0 && $draftCurrentMonth) {
                    $this->createDraftAssessment($service, $athlete, $period, $indicators, $normalization, $coach);

                    continue;
                }

                $scores = [];
                $indicatorIndex = 0;

                foreach ($indicators as $indicator) {
                    $indicatorIndex++;

                    if ($indicator->input_type === InputType::Computed) {
                        continue;
                    }

                    $norm = $normalization->findNorm($indicator, $athlete, $period);
                    if (! $norm) {
                        continue;
                    }

                    $progress = (5 - $monthOffset); // 0..5
                    $base = 52 + (($athleteIndex * 5 + $indicatorIndex * 3) % 18);
                    $desired = $base + $progress * 3.5;

                    if ($isTarget && $progress >= 3) {
                        $declineStep = $progress - 3;
                        $desired = $base + 3 * 3.5 - $declineStep * 7.5;
                    }

                    $desired = max(5, min(98, $desired));

                    $worst = (float) $norm->worst_value;
                    $best = (float) $norm->best_value;
                    $raw = $worst + ($desired / 100) * ($best - $worst);

                    $scores[$indicator->id] = round($raw, 2);
                }

                try {
                    $service->createForAthlete($athlete, [
                        'period' => $period->toDateString(),
                        'phase' => $phaseCycle[$monthOffset]?->value,
                        'status' => AssessmentStatus::Final->value,
                        'notes' => 'Penilaian bulanan '.$period->copy()->locale('id')->translatedFormat('F Y').'.',
                        'scores' => $scores,
                    ], $coach);
                } catch (\Throwable $e) {
                    // Lewati bila norma tidak tersedia untuk kombinasi tertentu.
                    report($e);
                }
            }
        }
    }

    /**
     * @param  Collection<int, Indicator>  $indicators
     */
    private function createDraftAssessment(
        AssessmentService $service,
        Athlete $athlete,
        Carbon $period,
        $indicators,
        NormalizationService $normalization,
        User $actor,
    ): void {
        $scores = [];
        $count = 0;

        foreach ($indicators as $indicator) {
            if ($indicator->input_type === InputType::Computed) {
                continue;
            }

            $norm = $normalization->findNorm($indicator, $athlete, $period);
            if (! $norm || $count >= 4) {
                continue;
            }

            $worst = (float) $norm->worst_value;
            $best = (float) $norm->best_value;
            $raw = $worst + (0.65 * ($best - $worst));
            $scores[$indicator->id] = round($raw, 2);
            $count++;
        }

        try {
            $service->createForAthlete($athlete, [
                'period' => $period->toDateString(),
                'phase' => AssessmentPhase::SpecificPrep->value,
                'status' => AssessmentStatus::Draft->value,
                'notes' => 'Draf penilaian bulan ini, masih menunggu data tes fisik.',
                'scores' => $scores,
            ], $actor);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * @param  Collection<int, Athlete>  $athletes
     */
    private function seedEventsNotesWellness(Dojo $dojo, User $coach, $athletes, Athlete $target): void
    {
        $now = now();

        AthleteEvent::create([
            'athlete_id' => $target->id,
            'type' => EventType::Competition->value,
            'title' => 'Kejuaraan Nasional Karate 2026',
            'start_date' => $now->copy()->subMonths(2)->toDateString(),
            'end_date' => $now->copy()->subMonths(2)->addDays(2)->toDateString(),
            'result' => 'Juara 2 Kumite U-18',
            'notes' => 'Tampil baik di babak final.',
        ]);

        AthleteEvent::create([
            'athlete_id' => $target->id,
            'type' => EventType::BeltExam->value,
            'title' => 'Ujian Sabuk Cokelat',
            'start_date' => $now->copy()->subMonths(4)->toDateString(),
            'result' => 'Lulus',
            'notes' => null,
        ]);

        AthleteEvent::create([
            'athlete_id' => $athletes[1]->id,
            'type' => EventType::Competition->value,
            'title' => 'Kejurda Kata 2026',
            'start_date' => $now->copy()->subMonth()->toDateString(),
            'result' => 'Juara 1',
            'notes' => 'Kata Seipai.',
        ]);

        AthleteEvent::create([
            'athlete_id' => $athletes[3]->id,
            'type' => EventType::Injury->value,
            'title' => 'Cedera pergelangan kaki',
            'start_date' => $now->copy()->subWeeks(3)->toDateString(),
            'end_date' => $now->copy()->subWeeks(1)->toDateString(),
            'notes' => 'Istirahat dan fisioterapi ringan.',
        ]);

        AthleteEvent::create([
            'athlete_id' => $athletes[4]->id,
            'type' => EventType::Other->value,
            'title' => 'Latihan bersama dojo mitra',
            'start_date' => $now->copy()->subDays(20)->toDateString(),
            'notes' => 'Sesi sparring bersama.',
        ]);

        CoachNote::create([
            'athlete_id' => $target->id,
            'author_id' => $coach->id,
            'body' => 'Progres kumite bagus, namun perlu memperbaiki kecepatan recovery setelah serangan. Fokus latihan kaki depan.',
            'is_shared' => true,
        ]);

        CoachNote::create([
            'athlete_id' => $target->id,
            'author_id' => $coach->id,
            'body' => 'Catatan privat: atlet tampak kurang percaya diri saat sparring dengan rekan senior. Jadwalkan sesi mental.',
            'is_shared' => false,
        ]);

        CoachNote::create([
            'athlete_id' => $athletes[1]->id,
            'author_id' => $coach->id,
            'body' => 'Kata sudah sangat rapi, tingkatkan kekuatan kuda-kuda dan daya tahan otot tungkai.',
            'is_shared' => true,
        ]);

        CoachNote::create([
            'athlete_id' => $athletes[2]->id,
            'author_id' => $coach->id,
            'body' => 'Catatan privat: pola makan perlu dijaga untuk menjaga kelas berat.',
            'is_shared' => false,
        ]);

        for ($i = 0; $i < 12; $i++) {
            $logDate = $now->copy()->subDays($i);
            WellnessLog::updateOrCreate(
                [
                    'athlete_id' => $target->id,
                    'log_date' => $logDate->toDateString(),
                ],
                [
                    'sleep_hours' => round(6.5 + (($i % 4) * 0.5), 1),
                    'sleep_quality' => 3 + ($i % 3),
                    'fatigue' => 4 + ($i % 4),
                    'notes' => $i % 5 === 0 ? 'Lelah setelah sesi intensitas tinggi.' : null,
                ],
            );
        }

        WellnessLog::updateOrCreate(
            [
                'athlete_id' => $athletes[1]->id,
                'log_date' => $now->copy()->subDay()->toDateString(),
            ],
            [
                'sleep_hours' => 8.0,
                'sleep_quality' => 4,
                'fatigue' => 3,
                'notes' => 'Kondisi bugar.',
            ],
        );
    }

    /**
     * @param  Collection<int, Athlete>  $athletes
     */
    private function seedAlerts($athletes, Athlete $target): void
    {
        /** @var AlertService $alerts */
        $alerts = app(AlertService::class);

        try {
            $alerts->generateAll(now(), false);
        } catch (\Throwable $e) {
            report($e);
        }

        $alerts->createIfNew(
            $athletes[7],
            AlertType::MissingAssessment,
            AlertSeverity::Info,
            'Penilaian bulan '.now()->copy()->locale('id')->translatedFormat('F Y').' untuk '.$athletes[7]->full_name.' belum difinalkan.',
            [
                'key' => 'missing_assessment:demo:'.now()->startOfMonth()->toDateString(),
                'period' => now()->startOfMonth()->toDateString(),
                'deadline_day' => (int) config('karate.assessment_deadline_day', 25),
            ],
            false,
        );

        $alerts->createIfNew(
            $target,
            AlertType::ScoreDecline,
            AlertSeverity::Warning,
            'Skor total '.$target->full_name.' turun dua bulan berturut-turut.',
            [
                'key' => 'score_decline:demo:'.now()->startOfMonth()->toDateString(),
                'period' => now()->startOfMonth()->toDateString(),
                'indicator_id' => null,
            ],
            false,
        );

        Alert::query()->whereNull('created_at')->update(['created_at' => now()]);
        Alert::query()->orderBy('id')->limit(1)->update(['read_at' => now()]);
    }

    private function seedReport(Athlete $target): void
    {
        try {
            app(ReportService::class)->generate($target, now()->startOfMonth()->toDateString());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
