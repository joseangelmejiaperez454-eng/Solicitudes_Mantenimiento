<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('gestionar-catalogos', fn (User $user) => $user->activo && $user->esAdministrador());
        Gate::define('ver-bitacora', fn (User $user) => $user->activo && $user->esAdministrador());
        Gate::define('ver-panel-supervisor', fn (User $user) => $user->activo && ($user->esSupervisor() || $user->esAdministrador()));

        // RNF-05 / HU-01: Máximo 5 intentos de inicio de sesión por minuto.
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)
                ->by($email.'|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Demasiados intentos de inicio de sesión. Por favor intenta de nuevo en 1 minuto.',
                    ], 429);
                });
        });
    }
}
