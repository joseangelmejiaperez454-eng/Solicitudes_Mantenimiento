<?php

use App\Http\Controllers\Api\AdjuntoController;
use App\Http\Controllers\Api\Admin\BitacoraController;
use App\Http\Controllers\Api\Admin\UsuarioController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\ComentarioController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\SolicitudController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Rutas públicas de autenticación
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
});

// Rutas protegidas por Sanctum + usuario activo
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
    // Perfil y sesión
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'changePassword']);
        Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
            ->middleware('throttle:1,1');
    });

    // Catálogos (lectura para cualquier autenticado)
    Route::get('/catalogos', [CatalogoController::class, 'index']);

    // Solicitudes
    Route::get('/solicitudes/duplicados', [SolicitudController::class, 'posiblesDuplicados']);
    Route::get('/tecnicos-disponibles', [SolicitudController::class, 'tecnicosDisponibles']);
    Route::get('/reportes/indicadores', [ReporteController::class, 'indicadores']);
    Route::get('/reportes/exportar-csv', [ReporteController::class, 'exportarCsv']);

    Route::get('/solicitudes', [SolicitudController::class, 'index']);
    Route::post('/solicitudes', [SolicitudController::class, 'store']);
    Route::get('/solicitudes/{solicitud}', [SolicitudController::class, 'show']);
    Route::put('/solicitudes/{solicitud}', [SolicitudController::class, 'update']);
    Route::patch('/solicitudes/{solicitud}/asignar', [SolicitudController::class, 'asignar']);
    Route::patch('/solicitudes/{solicitud}/prioridad', [SolicitudController::class, 'cambiarPrioridad']);
    Route::patch('/solicitudes/{solicitud}/estado', [SolicitudController::class, 'cambiarEstado']);
    Route::post('/solicitudes/{solicitud}/calificar', [SolicitudController::class, 'calificar']);

    // Comentarios y adjuntos privados
    Route::post('/solicitudes/{solicitud}/comentarios', [ComentarioController::class, 'store']);
    Route::get('/adjuntos/{adjunto}/descargar', [AdjuntoController::class, 'download']);

    // Notificaciones
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
    Route::patch('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);

    // Administración (usuarios, catálogos, bitácora)
    Route::prefix('admin')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::post('/usuarios', [UsuarioController::class, 'store']);
        Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show']);
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update']);

        Route::post('/categorias', [CatalogoController::class, 'storeCategoria']);
        Route::put('/categorias/{categoria}', [CatalogoController::class, 'updateCategoria']);
        Route::delete('/categorias/{categoria}', [CatalogoController::class, 'destroyCategoria']);

        Route::post('/ubicaciones', [CatalogoController::class, 'storeUbicacion']);
        Route::put('/ubicaciones/{ubicacion}', [CatalogoController::class, 'updateUbicacion']);
        Route::delete('/ubicaciones/{ubicacion}', [CatalogoController::class, 'destroyUbicacion']);

        Route::post('/prioridades', [CatalogoController::class, 'storePrioridad']);
        Route::put('/prioridades/{prioridad}', [CatalogoController::class, 'updatePrioridad']);
        Route::delete('/prioridades/{prioridad}', [CatalogoController::class, 'destroyPrioridad']);

        Route::get('/bitacora', [BitacoraController::class, 'index']);
    });
});
