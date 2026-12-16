<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\Dojo;
use App\Models\TrainingSession;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render_successfully(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $admin = $this->userWithRole('admin', $dojo);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'staff'));

        $pages = [
            ['athletes.index', 'Athletes/Index'],
            ['athletes.create', 'Athletes/Create'],
            ['indicators.index', 'Indicators/Index'],
            ['indicators.create', 'Indicators/Create'],
            ['radar-profiles.index', 'RadarProfiles/Index'],
            ['radar-profiles.create', 'RadarProfiles/Create'],
            ['users.index', 'Users/Index'],
            ['users.create', 'Users/Create'],
            ['dojos.index', 'Dojos/Index'],
            ['training-sessions.index', 'TrainingSessions/Index'],
            ['training-sessions.create', 'TrainingSessions/Create'],
            ['alerts.index', 'Alerts/Index'],
            ['profile.edit', 'Profile/Edit'],
        ];

        foreach ($pages as [$routeName, $component]) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }

        $this->actingAs($admin)
            ->get(route('dojos.create'))
            ->assertForbidden();

        $globalAdmin = $this->userWithRole('admin');

        $this->actingAs($globalAdmin)
            ->get(route('dojos.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dojos/Create'));
    }

    public function test_athlete_show_and_assessment_form_pages_render(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'discipline' => 'both',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('athletes.show', $athlete))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Athletes/Show')
                ->where('athlete.id', $athlete->id)
                ->has('radar.axes'));

        $this->actingAs($admin)
            ->get(route('assessments.create', $athlete))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assessments/Create')
                ->has('indicators'));
    }

    public function test_coach_dashboard_and_training_session_pages_render(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        $session = TrainingSession::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'session_date' => '2026-03-10',
        ]);

        $this->actingAs($coach)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'staff')
                ->where('stats.total_athletes', 1));

        $this->actingAs($coach)
            ->get(route('training-sessions.show', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TrainingSessions/Show')
                ->where('rows.0.athlete_id', $athlete->id));

        $this->actingAs($coach)
            ->get(route('training-sessions.edit', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('TrainingSessions/Edit'));
    }

    public function test_athlete_and_parent_personal_dashboards_render(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);

        $athleteUser = $this->userWithRole('athlete', $dojo);
        Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'user_id' => $athleteUser->id,
        ]);

        $this->actingAs($athleteUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'personal')
                ->where('viewerRole', 'athlete'));

        $parent = $this->userWithRole('parent', $dojo);
        $child = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);
        AthleteGuardian::factory()->create(['athlete_id' => $child->id, 'user_id' => $parent->id]);

        $this->actingAs($parent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'personal')
                ->where('viewerRole', 'parent')
                ->where('athlete.id', $child->id));
    }

    public function test_parent_without_children_gets_empty_dashboard(): void
    {
        $parent = $this->userWithRole('parent');

        $this->actingAs($parent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'empty'));
    }
}
