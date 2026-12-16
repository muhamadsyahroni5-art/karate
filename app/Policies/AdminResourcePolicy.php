<?php

namespace App\Policies;

use App\Models\User;

/**
 * Policy bersama untuk sumber daya konfigurasi admin (indikator, norma,
 * kategori, profil radar, pengguna, dojo).
 */
class AdminResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $user->isAdmin();
    }
}
