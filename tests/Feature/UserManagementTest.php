<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\Dojo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dojo_scoped_admin_creates_user_in_own_dojo_and_ignores_overposted_dojo(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pelatih Baru',
                'email' => 'pelatih.baru@example.test',
                'password' => 'rahasia123',
                'role' => 'coach',
                'dojo_id' => $otherDojo->id,
            ])
            ->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'pelatih.baru@example.test')->firstOrFail();

        $this->assertSame($dojo->id, $created->dojo_id);
        $this->assertTrue($created->hasRole('coach'));
    }

    public function test_global_admin_must_choose_dojo_when_creating_user(): void
    {
        $this->userWithRole('admin');

        $this->actingAs(User::query()->firstOrFail())
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Tanpa Dojo',
                'email' => 'tanpa.dojo@example.test',
                'password' => 'rahasia123',
                'role' => 'coach',
            ])
            ->assertSessionHasErrors('dojo_id');

        $this->assertDatabaseMissing('users', ['email' => 'tanpa.dojo@example.test']);
    }

    public function test_dojo_scoped_admin_cannot_link_user_to_other_dojo_athlete_or_parent(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $foreignAthlete = Athlete::factory()->create(['dojo_id' => $otherDojo->id]);
        $this->userWithRole('parent', $otherDojo);
        $initialUsers = User::query()->count();

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Akun Atlet',
                'email' => 'akun.atlet@example.test',
                'password' => 'rahasia123',
                'role' => 'athlete',
                'athlete_id' => $foreignAthlete->id,
            ])
            ->assertSessionHasErrors('athlete_id');

        $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Akun Wali',
                'email' => 'akun.wali@example.test',
                'password' => 'rahasia123',
                'role' => 'parent',
                'guardianships' => [
                    ['athlete_id' => $foreignAthlete->id, 'relationship' => 'Ayah'],
                ],
            ])
            ->assertSessionHasErrors('guardianships.0.athlete_id');

        $this->assertSame($initialUsers, User::query()->count());
        $this->assertSame(0, AthleteGuardian::query()->where('athlete_id', $foreignAthlete->id)->count());
        $this->assertNull($foreignAthlete->fresh()->user_id);
    }

    public function test_dojo_scoped_admin_cannot_edit_or_update_user_from_other_dojo(): void
    {
        $dojo = Dojo::factory()->create();
        $otherDojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $foreignCoach = $this->userWithRole('coach', $otherDojo);

        $this->actingAs($admin)
            ->get(route('users.edit', $foreignCoach))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('users.update', $foreignCoach), [
                'name' => 'Diubah',
                'email' => $foreignCoach->email,
                'role' => 'coach',
            ])
            ->assertForbidden();

        $this->assertSame($otherDojo->id, $foreignCoach->fresh()->dojo_id);
    }

    public function test_updating_athlete_role_replaces_previous_athlete_link(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $athleteUser = $this->userWithRole('athlete', $dojo);
        $firstAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'user_id' => $athleteUser->id]);
        $secondAthlete = Athlete::factory()->create(['dojo_id' => $dojo->id]);

        $this->actingAs($admin)
            ->put(route('users.update', $athleteUser), [
                'name' => $athleteUser->name,
                'email' => $athleteUser->email,
                'role' => 'athlete',
                'athlete_id' => $secondAthlete->id,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertNull($firstAthlete->fresh()->user_id);
        $this->assertSame($athleteUser->id, $secondAthlete->fresh()->user_id);
        $this->assertSame(1, Athlete::query()->where('user_id', $athleteUser->id)->count());
    }

    public function test_changing_role_away_from_coach_clears_coached_athletes(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo);
        $athlete = Athlete::factory()->create(['dojo_id' => $dojo->id, 'coach_id' => $coach->id]);

        $this->actingAs($admin)
            ->put(route('users.update', $coach), [
                'name' => $coach->name,
                'email' => $coach->email,
                'role' => 'parent',
                'guardianships' => [],
            ])
            ->assertRedirect(route('users.index'));

        $this->assertNull($athlete->fresh()->coach_id);
        $this->assertTrue($coach->fresh()->hasRole('parent'));
    }

    public function test_moving_user_to_another_dojo_clears_stale_cross_dojo_coach_assignments(): void
    {
        $dojoA = Dojo::factory()->create();
        $dojoB = Dojo::factory()->create();
        $globalAdmin = $this->userWithRole('admin');
        $coach = $this->userWithRole('coach', $dojoA);
        $athleteA = Athlete::factory()->create(['dojo_id' => $dojoA->id, 'coach_id' => $coach->id]);
        $athleteB = Athlete::factory()->create(['dojo_id' => $dojoB->id, 'coach_id' => $coach->id]);

        $this->actingAs($globalAdmin)
            ->put(route('users.update', $coach), [
                'name' => $coach->name,
                'email' => $coach->email,
                'role' => 'coach',
                'dojo_id' => $dojoB->id,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame($dojoB->id, $coach->fresh()->dojo_id);
        $this->assertNull($athleteA->fresh()->coach_id);
        $this->assertSame($coach->id, $athleteB->fresh()->coach_id);
    }

    public function test_deleting_user_clears_links_and_assignments_including_soft_deleted_athletes(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $target = $this->userWithRole('coach', $dojo, ['email' => 'target@example.test']);
        $parent = $this->userWithRole('parent', $dojo);

        $activeAthlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $target->id,
            'user_id' => $target->id,
        ]);
        $archivedAthlete = Athlete::factory()->create([
            'dojo_id' => $dojo->id,
            'coach_id' => $target->id,
        ]);
        $archivedAthlete->delete();
        AthleteGuardian::factory()->create([
            'athlete_id' => $activeAthlete->id,
            'user_id' => $parent->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $parent))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('athlete_guardians', ['user_id' => $parent->id]);
        $this->assertSoftDeleted('users', ['id' => $parent->id]);
        $this->assertSame('deleted-'.$parent->id.'-'.$parent->email, User::withTrashed()->findOrFail($parent->id)->email);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'));

        $this->assertNull($activeAthlete->fresh()->coach_id);
        $this->assertNull($activeAthlete->fresh()->user_id);
        $this->assertNull(Athlete::withTrashed()->findOrFail($archivedAthlete->id)->coach_id);
        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_deleted_user_email_can_be_reused(): void
    {
        $dojo = Dojo::factory()->create();
        $admin = $this->userWithRole('admin', $dojo);
        $coach = $this->userWithRole('coach', $dojo, ['email' => 'reuse@example.test']);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $coach))
            ->assertRedirect(route('users.index'));

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pengguna Pengganti',
                'email' => 'reuse@example.test',
                'password' => 'rahasia123',
                'role' => 'coach',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'reuse@example.test',
            'deleted_at' => null,
        ]);
    }
}
