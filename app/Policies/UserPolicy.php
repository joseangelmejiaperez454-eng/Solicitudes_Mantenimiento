<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo && $user->esAdministrador();
    }

    public function view(User $user, User $model): bool
    {
        return $user->activo && $user->esAdministrador();
    }

    public function create(User $user): bool
    {
        return $user->activo && $user->esAdministrador();
    }

    public function update(User $user, User $model): bool
    {
        return $user->activo && $user->esAdministrador();
    }
}
