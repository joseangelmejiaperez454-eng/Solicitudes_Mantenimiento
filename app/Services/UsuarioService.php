<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuarioService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): User
    {
        return User::create([
            'role_id' => $datos['role_id'],
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'telefono' => $datos['telefono'] ?? null,
            'activo' => $datos['activo'] ?? true,
            // HU-21: Los usuarios creados por el Administrador se marcan como verificados.
            'email_verified_at' => now(),
        ])->load('role');
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(User $usuario, User $admin, array $datos): User
    {
        $usuario->loadMissing('role');

        $nuevoRoleId = isset($datos['role_id']) ? (int) $datos['role_id'] : $usuario->role_id;
        $nuevoActivo = array_key_exists('activo', $datos) ? (bool) $datos['activo'] : $usuario->activo;

        $adminRole = Role::where('nombre', Role::ADMINISTRADOR)->firstOrFail();

        // RN-10: No puede quedar el sistema sin al menos un Administrador activo.
        $dejaDeSerAdminActivo = $usuario->esAdministrador()
            && $usuario->activo
            && ($nuevoRoleId !== $adminRole->id || ! $nuevoActivo);

        if ($dejaDeSerAdminActivo) {
            $otrosAdminsActivos = User::where('role_id', $adminRole->id)
                ->where('activo', true)
                ->where('id', '!=', $usuario->id)
                ->count();

            if ($otrosAdminsActivos === 0) {
                throw new ReglaNegocioException('No puede quedar el sistema sin al menos un Administrador activo.');
            }
        }

        // RN-09: Desactivar un usuario con solicitudes abiertas exige reasignarlas antes.
        if ($usuario->activo && ! $nuevoActivo) {
            $tieneAbiertasAsignadas = Solicitud::noFinalizadas()
                ->where('tecnico_id', $usuario->id)
                ->exists();

            if ($tieneAbiertasAsignadas) {
                throw new ReglaNegocioException('El técnico tiene solicitudes abiertas asignadas. Debe reasignarlas antes de desactivar el usuario.');
            }
        }

        return DB::transaction(function () use ($usuario, $datos, $nuevoRoleId, $nuevoActivo) {
            $usuario->fill([
                'role_id' => $nuevoRoleId,
                'name' => $datos['name'] ?? $usuario->name,
                'email' => $datos['email'] ?? $usuario->email,
                'telefono' => array_key_exists('telefono', $datos) ? $datos['telefono'] : $usuario->telefono,
                'activo' => $nuevoActivo,
            ]);

            if (! empty($datos['password'])) {
                $usuario->password = Hash::make($datos['password']);
            }

            $usuario->save();

            return $usuario->fresh('role');
        });
    }
}
