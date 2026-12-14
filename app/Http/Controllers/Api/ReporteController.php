<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function indicadores(Request $request): JsonResponse
    {
        Gate::authorize('ver-panel-supervisor');

        [$desde, $hasta] = $this->resolverPeriodo($request);

        $baseQuery = Solicitud::query()
            ->when($desde, fn (Builder $q) => $q->where('created_at', '>=', $desde))
            ->when($hasta, fn (Builder $q) => $q->where('created_at', '<=', $hasta));

        $totalesPorEstado = Estado::query()
            ->leftJoin('solicitudes', function ($join) use ($desde, $hasta) {
                $join->on('estados.id', '=', 'solicitudes.estado_id')
                    ->whereNull('solicitudes.deleted_at');
                if ($desde) {
                    $join->where('solicitudes.created_at', '>=', $desde);
                }
                if ($hasta) {
                    $join->where('solicitudes.created_at', '<=', $hasta);
                }
            })
            ->groupBy('estados.id', 'estados.nombre', 'estados.slug', 'estados.orden')
            ->orderBy('estados.orden')
            ->selectRaw('estados.id, estados.nombre, estados.slug, COUNT(solicitudes.id) as total')
            ->get();

        $vencidas = (clone $baseQuery)->vencidas()->count();

        $porCategoria = Categoria::query()
            ->leftJoin('solicitudes', function ($join) use ($desde, $hasta) {
                $join->on('categorias.id', '=', 'solicitudes.categoria_id')
                    ->whereNull('solicitudes.deleted_at');
                if ($desde) {
                    $join->where('solicitudes.created_at', '>=', $desde);
                }
                if ($hasta) {
                    $join->where('solicitudes.created_at', '<=', $hasta);
                }
            })
            ->groupBy('categorias.id', 'categorias.nombre')
            ->orderByDesc('total')
            ->selectRaw('categorias.id, categorias.nombre, COUNT(solicitudes.id) as total')
            ->get();

        $cargaPorTecnico = User::query()
            ->whereHas('role', fn (Builder $q) => $q->where('nombre', Role::TECNICO))
            ->where('activo', true)
            ->withCount([
                'solicitudesAsignadas as carga_abierta' => fn (Builder $q) => $q->noFinalizadas(),
            ])
            ->withAvg([
                'solicitudesAsignadas as calificacion_promedio' => function (Builder $q) use ($desde, $hasta) {
                    $q->whereNotNull('calificacion')
                        ->when($desde, fn (Builder $sq) => $sq->where('created_at', '>=', $desde))
                        ->when($hasta, fn (Builder $sq) => $sq->where('created_at', '<=', $hasta));
                },
            ], 'calificacion')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $tiempoPromedioHoras = (clone $baseQuery)
            ->whereNotNull('resuelta_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, resuelta_at) / 3600) as promedio_horas')
            ->value('promedio_horas');

        return response()->json([
            'periodo' => [
                'desde' => $desde?->timezone('America/Bogota')->toIso8601String(),
                'hasta' => $hasta?->timezone('America/Bogota')->toIso8601String(),
            ],
            'totales_por_estado' => $totalesPorEstado,
            'vencidas' => $vencidas,
            'por_categoria' => $porCategoria,
            'carga_por_tecnico' => $cargaPorTecnico->map(fn (User $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'carga_abierta' => $t->carga_abierta,
                'calificacion_promedio' => $t->calificacion_promedio !== null
                    ? round((float) $t->calificacion_promedio, 2)
                    : null,
            ]),
            'tiempo_promedio_resolucion_horas' => $tiempoPromedioHoras !== null
                ? round((float) $tiempoPromedioHoras, 2)
                : null,
        ]);
    }

    public function exportarCsv(Request $request): StreamedResponse
    {
        Gate::authorize('ver-panel-supervisor');

        $query = Solicitud::query()
            ->with([
                'solicitante:id,name',
                'tecnico:id,name',
                'categoria:id,nombre',
                'ubicacion:id,nombre',
                'prioridad:id,nombre',
                'estado:id,nombre,slug',
            ])
            ->orderByDesc('created_at');

        if ($request->filled('estado')) {
            $slug = $request->string('estado');
            $query->whereHas('estado', fn (Builder $q) => $q->where('slug', $slug));
        }

        if ($request->filled('prioridad_id')) {
            $query->where('prioridad_id', (int) $request->input('prioridad_id'));
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', (int) $request->input('categoria_id'));
        }

        if ($request->filled('ubicacion_id')) {
            $query->where('ubicacion_id', (int) $request->input('ubicacion_id'));
        }

        if ($request->filled('tecnico_id')) {
            $query->where('tecnico_id', (int) $request->input('tecnico_id'));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->string('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->string('fecha_hasta'));
        }

        if ($request->boolean('vencidas')) {
            $query->vencidas();
        }

        if ($request->filled('buscar')) {
            $termino = '%'.trim((string) $request->input('buscar')).'%';
            $query->where(function (Builder $q) use ($termino) {
                $q->where('codigo', 'like', $termino)
                    ->orWhere('titulo', 'like', $termino);
            });
        }

        $nombreArchivo = 'solicitudes_'.now()->timezone('America/Bogota')->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // HU-18: UTF-8 con BOM
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Código',
                'Título',
                'Solicitante',
                'Técnico',
                'Categoría',
                'Ubicación',
                'Prioridad',
                'Estado',
                'Fecha creación',
                'Fecha límite',
                'Fecha resolución',
                'Calificación',
            ]);

            $query->chunk(500, function ($solicitudes) use ($handle) {
                foreach ($solicitudes as $s) {
                    fputcsv($handle, [
                        $s->codigo,
                        $s->titulo,
                        $s->solicitante?->name ?? '',
                        $s->tecnico?->name ?? 'Sin asignar',
                        $s->categoria?->nombre ?? '',
                        $s->ubicacion?->nombre ?? '',
                        $s->prioridad?->nombre ?? '',
                        $s->estado?->nombre ?? '',
                        $s->created_at?->timezone('America/Bogota')->format('Y-m-d H:i') ?? '',
                        $s->fecha_limite?->timezone('America/Bogota')->format('Y-m-d H:i') ?? '',
                        $s->resuelta_at?->timezone('America/Bogota')->format('Y-m-d H:i') ?? '',
                        $s->calificacion ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function resolverPeriodo(Request $request): array
    {
        $periodo = (string) $request->input('periodo', '30d');
        $ahora = now()->timezone('America/Bogota');

        return match ($periodo) {
            '7d' => [$ahora->copy()->subDays(7)->startOfDay(), $ahora->copy()->endOfDay()],
            'mes_actual' => [$ahora->copy()->startOfMonth(), $ahora->copy()->endOfDay()],
            'personalizado' => [
                $request->filled('fecha_desde') ? Carbon::parse($request->input('fecha_desde'), 'America/Bogota')->startOfDay() : null,
                $request->filled('fecha_hasta') ? Carbon::parse($request->input('fecha_hasta'), 'America/Bogota')->endOfDay() : null,
            ],
            default => [$ahora->copy()->subDays(30)->startOfDay(), $ahora->copy()->endOfDay()],
        };
    }
}
