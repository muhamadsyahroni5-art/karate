<?php

namespace Tests;

use App\Models\Dojo;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function seedRoles(): void
    {
        if (Role::query()->doesntExist()) {
            $this->seed(RoleSeeder::class);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(string $role, ?Dojo $dojo = null, array $attributes = []): User
    {
        $this->seedRoles();

        $user = User::factory()->create([
            'dojo_id' => $dojo?->id,
            ...$attributes,
        ]);

        $user->assignRole($role);

        return $user;
    }
}
