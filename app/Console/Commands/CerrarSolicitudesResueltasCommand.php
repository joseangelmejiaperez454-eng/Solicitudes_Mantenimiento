<?php

namespace App\Console\Commands;

use App\Models\Estado;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Console\Command;

class CerrarSolicitudesResueltasCommand extends Command
{
    protected $signature = 'solicitudes:cerrar-resueltas';

    protected $description = 'Cierra automáticamente las solicitudes en estado Resuelta con más de 3 días sin respuesta del solicitante.';

    public function handle(SolicitudService $solicitudService): int
    {
        $estadoResuelta = Estado::where('slug', Estado::SLUG_RESUELTA)->first();
        if (! $estadoResuelta) {
            return self::SUCCESS;
        }

        $limite = now()->subDays(3);
        $cerradas = 0;

        Solicitud::where('estado_id', $estadoResuelta->id)
            ->where('resuelta_at', '<=', $limite)
            ->chunkById(100, function ($solicitudes) use ($solicitudService, &$cerradas) {
                foreach ($solicitudes as $solicitud) {
                    $solicitudService->cambiarEstado($solicitud, null, Estado::SLUG_CERRADA);
                    $cerradas++;
                }
            });

        $this->info("Solicitudes cerradas automáticamente: {$cerradas}");

        return self::SUCCESS;
    }
}
