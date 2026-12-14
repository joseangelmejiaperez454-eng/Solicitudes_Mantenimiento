<?php

namespace App\Policies;

use App\Models\User;

class HistorialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo && $user->esAdministrador();
    }
}
