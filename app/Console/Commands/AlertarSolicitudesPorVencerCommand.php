<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\SolicitudNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AlertarSolicitudesPorVencerCommand extends Command
{
    protected $signature = 'solicitudes:alertar-vencimientos';

    protected $description = 'Envía alertas a supervisores cuando una solicitud tiene menos del 20% de su plazo restante o ya venció.';

    public function handle(): int
    {
        $supervisores = User::whereHas('role', fn ($q) => $q->where('nombre', Role::SUPERVISOR))
            ->where('activo', true)
            ->get();

        if ($supervisores->isEmpty()) {
            return self::SUCCESS;
        }

        $ahora = now();
        $alertasPorVencer = 0;
        $alertasVencidas = 0;

        Solicitud::with(['prioridad', 'estado'])
            ->noFinalizadas()
            ->where(function ($q) {
                $q->whereNull('alerta_por_vencer_at')
                    ->orWhereNull('alerta_vencida_at');
            })
            ->chunkById(100, function ($solicitudes) use ($supervisores, $ahora, &$alertasPorVencer, &$alertasVencidas) {
                foreach ($solicitudes as $solicitud) {
                    if ($solicitud->fecha_limite->lte($ahora) && $solicitud->alerta_vencida_at === null) {
                        Notification::send($supervisores, new SolicitudNotification(
                            $solicitud,
                            'Solicitud vencida',
                            "La solicitud {$solicitud->codigo} superó su fecha límite ({$solicitud->fecha_limite->format('Y-m-d H:i')}).",
                            'alerta_vencida'
                        ));
                        $solicitud->alerta_vencida_at = $ahora;
                        $solicitud->save();
                        $alertasVencidas++;

                        continue;
                    }

                    if ($solicitud->alerta_por_vencer_at === null && $solicitud->fecha_limite->gt($ahora)) {
                        $plazoTotalSegundos = $solicitud->created_at->diffInSeconds($solicitud->fecha_limite);
                        $restanteSegundos = $ahora->diffInSeconds($solicitud->fecha_limite);

                        if ($plazoTotalSegundos > 0 && ($restanteSegundos / $plazoTotalSegundos) < 0.20) {
                            Notification::send($supervisores, new SolicitudNotification(
                                $solicitud,
                                'Solicitud próxima a vencer',
                                "A la solicitud {$solicitud->codigo} le queda menos del 20% de su plazo.",
                                'alerta_por_vencer'
                            ));
                            $solicitud->alerta_por_vencer_at = $ahora;
                            $solicitud->save();
                            $alertasPorVencer++;
                        }
                    }
                }
            });

        $this->info("Alertas enviadas — Por vencer: {$alertasPorVencer}, Vencidas: {$alertasVencidas}");

        return self::SUCCESS;
    }
}
