<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\AthleteTarget;
use App\Models\Dojo;
use App\Models\Indicator;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AthleteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('athletes.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_athlete_with_guardian(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);
        $parent = $this->userWithRole('parent', $dojo);

        $response = $this->actingAs($admin)->post(route('athletes.store'), [
            'full_name' => 'Andi Pratama',
            'birth_date' => '2010-05-12',
            'gender' => 'M',
            'weight_kg' => 55.5,
            'belt_rank' => 'Hijau',
            'discipline' => 'kumite',
            'status' => 'active',
            'coach_id' => $coach->id,
            'guardians' => [
                ['user_id' => $parent->id, 'relationship' => 'Ayah'],
            ],
        ]);

        $athlete = Athlete::query()->where('full_name', 'Andi Pratama')->firstOrFail();

        $response->assertRedirect(route('athletes.show', $athlete));
        $this->assertSame($dojo->id, $athlete->dojo_id);
        $this->assertSame($coach->id, $athlete->coach_id);
        $this->assertDatabaseHas('athlete_guardians', [
            'athlete_id' => $athlete->id,
            'user_id' => $parent->id,
            'relationship' => 'Ayah',
        ]);
    }

    public function test_create_athlete_validates_required_fields_and_guardian_role(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);

        $this->actingAs($admin)
            ->from(route('athletes.create'))
            ->post(route('athletes.store'), [
                'full_name' => '',
                'birth_date' => now()->addDay()->toDateString(),
                'gender' => 'X',
                'weight_kg' => 5,
                'belt_rank' => '',
                'discipline' => 'invalid',
                'status' => 'invalid',
            ])
            ->assertSessionHasErrors(['full_name', 'birth_date', 'gender', 'weight_kg', 'belt_rank', 'discipline', 'status']);

        $this->actingAs($admin)
            ->from(route('athletes.create'))
            ->post(route('athletes.store'), [
                'full_name' => 'Budi Santoso',
                'birth_date' => '2011-02-02',
                'gender' => 'M',
                'weight_kg' => 48,
                'belt_rank' => 'Putih',
                'discipline' => 'both',
                'status' => 'active',
                'guardians' => [
                    ['user_id' => $coach->id, 'relationship' => 'Wali'],
                ],
            ])
            ->assertSessionHasErrors('guardians.0.user_id');

        $this->assertDatabaseCount('athletes', 0);
    }

    public function test_coach_creating_athlete_is_forced_to_be_the_coach_and_dojo_scoped(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);

        $this->actingAs($coach)
            ->post(route('athletes.store'), [
                'full_name' => 'Budi Santoso',
                'birth_date' => '2011-02-02',
                'gender' => 'M',
                'weight_kg' => 48,
                'belt_rank' => 'Putih',
                'discipline' => 'both',
                'status' => 'active',
                'coach_id' => $otherCoach->id,
                'dojo_id' => $otherDojo->id,
            ])
            ->assertRedirect();

        $athlete = Athlete::query()->where('full_name', 'Budi Santoso')->firstOrFail();

        $this->assertSame($dojo->id, $athlete->dojo_id);
        $this->assertSame($coach->id, $athlete->coach_id);
    }

    public function test_athlete_index_filters_and_scopes_coach(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);

        $own = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'full_name' => 'Rina Kusuma',
            'belt_rank' => 'Hitam',
            'discipline' => 'kata',
            'status' => 'active',
        ]);

        Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $otherCoach->id,
            'full_name' => 'Rina Lain',
            'belt_rank' => 'Hitam',
            'discipline' => 'kata',
            'status' => 'active',
        ]);

        Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'full_name' => 'Rina Nonaktif',
            'belt_rank' => 'Hitam',
            'discipline' => 'kata',
            'status' => 'inactive',
        ]);

        $this->actingAs($coach)
            ->get(route('athletes.index', ['search' => 'Rina', 'status' => 'active', 'belt' => 'Hitam']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Athletes/Index')
                ->has('athletes.data', 1)
                ->where('athletes.data.0.id', $own->id));
    }

    public function test_coach_can_update_own_athlete_but_coach_id_is_preserved(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $otherCoach = $this->userWithRole('coach', $dojo);

        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
        ]);

        $this->actingAs($coach)
            ->put(route('athletes.update', $athlete), [
                'full_name' => 'Nama Baru',
                'birth_date' => $athlete->birth_date->toDateString(),
                'gender' => $athlete->gender->value,
                'weight_kg' => 61,
                'belt_rank' => 'Cokelat',
                'discipline' => $athlete->discipline->value,
                'status' => 'active',
                'coach_id' => $otherCoach->id,
            ])
            ->assertRedirect(route('athletes.show', $athlete));

        $athlete->refresh();
        $this->assertSame('Nama Baru', $athlete->full_name);
        $this->assertSame($coach->id, $athlete->coach_id);
    }

    public function test_coach_can_set_individual_load_thresholds_for_athlete(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
        ]);

        $payload = [
            'full_name' => $athlete->full_name,
            'birth_date' => $athlete->birth_date->toDateString(),
            'gender' => $athlete->gender->value,
            'weight_kg' => 60,
            'belt_rank' => $athlete->belt_rank,
            'discipline' => $athlete->discipline->value,
            'status' => 'active',
        ];

        $this->actingAs($coach)
            ->put(route('athletes.update', $athlete), [
                ...$payload,
                'load_spike_threshold' => 0.25,
                'load_spike_min_load' => 1500,
            ])
            ->assertRedirect(route('athletes.show', $athlete));

        $athlete->refresh();
        $this->assertSame(0.25, (float) $athlete->load_spike_threshold);
        $this->assertSame(1500, $athlete->load_spike_min_load);

        $this->actingAs($coach)
            ->from(route('athletes.edit', $athlete))
            ->put(route('athletes.update', $athlete), [
                ...$payload,
                'load_spike_threshold' => 1.5,
                'load_spike_min_load' => -10,
            ])
            ->assertSessionHasErrors(['load_spike_threshold', 'load_spike_min_load']);
    }

    public function test_admin_can_soft_delete_and_restore_athlete(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id]);

        $this->actingAs($admin)
            ->delete(route('athletes.destroy', $athlete))
            ->assertRedirect(route('athletes.index'));

        $this->assertSoftDeleted('athletes', ['id' => $athlete->id]);

        $this->actingAs($admin)
            ->get(route('athletes.index'))
            ->assertInertia(fn (Assert $page) => $page->has('athletes.data', 0));

        $athlete->restore();
        $this->assertNotSoftDeleted('athletes', ['id' => $athlete->id]);
    }

    public function test_athlete_experience_records_work_for_coach(): void
    {
        $dojo = Dojo::factory()->create();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
        ]);

        $indicator = Indicator::factory()->create();

        $this->actingAs($coach)
            ->post(route('targets.store', $athlete), [
                'valid_from' => '2026-03-01',
                'targets' => [$indicator->id => 80],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('athlete_targets', [
            'athlete_id' => $athlete->id,
            'indicator_id' => $indicator->id,
            'target_score' => 80,
        ]);

        $this->actingAs($coach)
            ->post(route('events.store', $athlete), [
                'type' => 'competition',
                'title' => 'Kejuaraan Daerah',
                'start_date' => '2026-03-15',
                'result' => 'Juara 1',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($coach)
            ->post(route('notes.store', $athlete), [
                'body' => 'Catatan privat pelatih.',
                'is_shared' => false,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('athlete_events', [
            'athlete_id' => $athlete->id,
            'title' => 'Kejuaraan Daerah',
        ]);
        $this->assertDatabaseHas('coach_notes', [
            'athlete_id' => $athlete->id,
            'author_id' => $coach->id,
            'body' => 'Catatan privat pelatih.',
            'is_shared' => 0,
        ]);
        $this->assertSame(0, AthleteGuardian::query()->count());
    }

    public function test_dojo_scoped_admin_cannot_link_athlete_to_foreign_coach_account_or_guardian(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $foreignCoach = $this->userWithRole('coach', $otherDojo);
        $foreignAthleteUser = $this->userWithRole('athlete', $otherDojo);
        $foreignParent = $this->userWithRole('parent', $otherDojo);

        $base = [
            'full_name' => 'Atlet Lintas Dojo',
            'birth_date' => '2011-02-02',
            'gender' => 'M',
            'weight_kg' => 48,
            'belt_rank' => 'Putih',
            'discipline' => 'both',
            'status' => 'active',
        ];

        $this->actingAs($admin)
            ->from(route('athletes.create'))
            ->post(route('athletes.store'), [...$base, 'coach_id' => $foreignCoach->id])
            ->assertSessionHasErrors('coach_id');

        $this->actingAs($admin)
            ->from(route('athletes.create'))
            ->post(route('athletes.store'), [...$base, 'user_id' => $foreignAthleteUser->id])
            ->assertSessionHasErrors('user_id');

        $this->actingAs($admin)
            ->from(route('athletes.create'))
            ->post(route('athletes.store'), [
                ...$base,
                'guardians' => [
                    ['user_id' => $foreignParent->id, 'relationship' => 'Ayah'],
                ],
            ])
            ->assertSessionHasErrors('guardians.0.user_id');

        $this->assertDatabaseCount('athletes', 0);
        $this->assertDatabaseCount('athlete_guardians', 0);
    }

    public function test_dojo_scoped_admin_update_preserves_athlete_dojo_and_validates_coach_same_dojo(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);
        $foreignCoach = $this->userWithRole('coach', $otherDojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'discipline' => 'both',
            'status' => 'active',
        ]);

        $payload = [
            'full_name' => $athlete->full_name,
            'birth_date' => $athlete->birth_date->toDateString(),
            'gender' => $athlete->gender->value,
            'weight_kg' => $athlete->weight_kg,
            'belt_rank' => $athlete->belt_rank,
            'discipline' => $athlete->discipline->value,
            'status' => $athlete->status->value,
            'coach_id' => $foreignCoach->id,
            'dojo_id' => $otherDojo->id,
        ];

        $this->actingAs($admin)
            ->from(route('athletes.edit', $athlete))
            ->put(route('athletes.update', $athlete), $payload)
            ->assertSessionHasErrors('coach_id');

        $payload['coach_id'] = $coach->id;

        $this->actingAs($admin)
            ->put(route('athletes.update', $athlete), $payload)
            ->assertRedirect(route('athletes.show', $athlete));

        $athlete->refresh();
        $this->assertSame($dojo->id, $athlete->dojo_id);
        $this->assertSame($coach->id, $athlete->coach_id);
    }

    public function test_athlete_targets_are_filtered_by_selected_period(): void
    {
        $this->seed(CoreSeeder::class);
        $dojo = Dojo::query()->firstOrFail();
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $coach->id,
            'gender' => 'M',
            'birth_date' => '2010-01-01',
            'discipline' => 'both',
            'status' => 'active',
        ]);
        $indicator = Indicator::query()->where('code', 'speed')->firstOrFail();

        AthleteTarget::create([
            'athlete_id' => $athlete->id,
            'indicator_id' => $indicator->id,
            'valid_from' => '2026-02-01',
            'valid_until' => '2026-02-28',
            'target_score' => 70,
        ]);
        AthleteTarget::create([
            'athlete_id' => $athlete->id,
            'indicator_id' => $indicator->id,
            'valid_from' => '2026-03-01',
            'valid_until' => null,
            'target_score' => 80,
        ]);

        $this->actingAs($coach)
            ->get(route('athletes.show', ['athlete' => $athlete, 'period' => '2026-02-01']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('targets', fn ($targets) => isset($targets[$indicator->id])
                    && (float) $targets[$indicator->id]['target_score'] === 70.0));

        $this->actingAs($coach)
            ->get(route('athletes.show', ['athlete' => $athlete, 'period' => '2026-03-01']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('targets', fn ($targets) => isset($targets[$indicator->id])
                    && (float) $targets[$indicator->id]['target_score'] === 80.0));
    }
}
