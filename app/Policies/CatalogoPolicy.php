<?php

namespace App\Policies;

use App\Models\User;

class CatalogoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo;
    }

    public function manage(User $user): bool
    {
        return $user->activo && $user->esAdministrador();
    }
}
