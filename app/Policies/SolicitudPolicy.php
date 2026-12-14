<?php

namespace App\Policies;

use App\Models\Estado;
use App\Models\Solicitud;
use App\Models\User;

class SolicitudPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo;
    }

    public function view(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($user->esSupervisor() || $user->esAdministrador()) {
            return true;
        }

        if ($user->esSolicitante()) {
            return (int) $solicitud->solicitante_id === $user->id;
        }

        if ($user->esTecnico()) {
            return (int) $solicitud->tecnico_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->activo && ($user->esSolicitante() || $user->esSupervisor());
    }

    public function update(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo || ! $user->esSolicitante()) {
            return false;
        }

        $solicitud->loadMissing('estado');

        return (int) $solicitud->solicitante_id === $user->id
            && $solicitud->estado->slug === Estado::SLUG_PENDIENTE;
    }

    public function assign(User $user, Solicitud $solicitud): bool
    {
        return $user->activo && $user->esSupervisor();
    }

    public function changePriority(User $user, Solicitud $solicitud): bool
    {
        return $user->activo && $user->esSupervisor();
    }

    public function comment(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($user->esSupervisor()) {
            return true;
        }

        if ($user->esSolicitante()) {
            return (int) $solicitud->solicitante_id === $user->id;
        }

        if ($user->esTecnico()) {
            return (int) $solicitud->tecnico_id === $user->id;
        }

        return false;
    }

    public function downloadAttachment(User $user, Solicitud $solicitud): bool
    {
        return $this->view($user, $solicitud);
    }

    public function rate(User $user, Solicitud $solicitud): bool
    {
        return $user->activo
            && $user->esSolicitante()
            && (int) $solicitud->solicitante_id === $user->id;
    }
}
