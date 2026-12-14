<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitud\AsignarTecnicoRequest;
use App\Http\Requests\Solicitud\CalificarSolicitudRequest;
use App\Http\Requests\Solicitud\CambiarEstadoRequest;
use App\Http\Requests\Solicitud\CambiarPrioridadRequest;
use App\Http\Requests\Solicitud\StoreSolicitudRequest;
use App\Http\Requests\Solicitud\UpdateSolicitudRequest;
use App\Http\Resources\SolicitudResource;
use App\Models\Estado;
use App\Models\Prioridad;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\SolicitudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SolicitudController extends Controller
{
    public function __construct(
        private readonly SolicitudService $solicitudService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Solicitud::class);

        $user = $request->user();
        $perPage = min(max((int) $request->input('per_page', 15), 1), 25);

        $query = Solicitud::query()
            ->with([
                'solicitante:id,name,email',
                'tecnico:id,name',
                'categoria:id,nombre',
                'ubicacion:id,nombre,parent_id',
                'prioridad:id,nombre,nivel,horas_limite',
                'estado:id,nombre,slug,es_final',
            ]);

        if ($user->esSolicitante()) {
            $query->where('solicitante_id', $user->id)
                ->orderByDesc('created_at');
        } elseif ($user->esTecnico()) {
            $query->where('tecnico_id', $user->id);

            if ($request->boolean('historial_tecnico')) {
                $query->whereHas('estado', fn ($q) => $q->whereIn('slug', [Estado::SLUG_RESUELTA, Estado::SLUG_CERRADA]))
                    ->orderByDesc('resuelta_at');
            } else {
                $query->noFinalizadas()
                    ->join('prioridades', 'solicitudes.prioridad_id', '=', 'prioridades.id')
                    ->orderByDesc('prioridades.nivel')
                    ->orderBy('solicitudes.fecha_limite')
                    ->select('solicitudes.*');
            }
        } else {
            // Supervisor / Administrador: Pendientes primero, luego prioridad y antigüedad.
            $query->join('estados', 'solicitudes.estado_id', '=', 'estados.id')
                ->join('prioridades', 'solicitudes.prioridad_id', '=', 'prioridades.id')
                ->orderByRaw('CASE WHEN estados.slug = ? THEN 0 ELSE 1 END', [Estado::SLUG_PENDIENTE])
                ->orderByDesc('prioridades.nivel')
                ->orderBy('solicitudes.created_at')
                ->select('solicitudes.*');
        }

        // Filtros combinados (HU-04, HU-08, HU-26)
        if ($request->filled('estado')) {
            $slug = $request->string('estado');
            $query->whereHas('estado', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('prioridad_id')) {
            $query->where('solicitudes.prioridad_id', (int) $request->input('prioridad_id'));
        }

        if ($request->filled('categoria_id')) {
            $query->where('solicitudes.categoria_id', (int) $request->input('categoria_id'));
        }

        if ($request->filled('ubicacion_id')) {
            $query->where('solicitudes.ubicacion_id', (int) $request->input('ubicacion_id'));
        }

        if ($request->filled('tecnico_id') && ($user->esSupervisor() || $user->esAdministrador())) {
            $query->where('solicitudes.tecnico_id', (int) $request->input('tecnico_id'));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('solicitudes.created_at', '>=', $request->string('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('solicitudes.created_at', '<=', $request->string('fecha_hasta'));
        }

        if ($request->boolean('vencidas')) {
            $query->vencidas();
        }

        if ($request->filled('buscar')) {
            $termino = '%'.trim((string) $request->input('buscar')).'%';
            $query->where(function ($q) use ($termino) {
                $q->where('solicitudes.codigo', 'like', $termino)
                    ->orWhere('solicitudes.titulo', 'like', $termino);
            });
        }

        return SolicitudResource::collection($query->paginate($perPage));
    }

    public function store(StoreSolicitudRequest $request): JsonResponse
    {
        Gate::authorize('create', Solicitud::class);

        $solicitud = $this->solicitudService->crear(
            $request->user(),
            $request->validated(),
            $request->file('adjuntos', [])
        );

        return response()->json([
            'message' => 'Solicitud creada correctamente.',
            'data' => new SolicitudResource($solicitud),
        ], 201);
    }

    public function show(Request $request, Solicitud $solicitud): SolicitudResource
    {
        Gate::authorize('view', $solicitud);

        $solicitud->load([
            'solicitante:id,name,email',
            'tecnico:id,name',
            'registradaPor:id,name',
            'categoria:id,nombre',
            'ubicacion:id,nombre,parent_id',
            'prioridad:id,nombre,nivel,horas_limite',
            'prioridadSugerida:id,nombre',
            'estado:id,nombre,slug,es_final',
            'adjuntos',
            'comentarios.user:id,name',
            'comentarios.adjuntos',
            'historial.user:id,name',
        ]);

        return new SolicitudResource($solicitud);
    }

    public function update(UpdateSolicitudRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('update', $solicitud);

        $solicitud = $this->solicitudService->editarPendiente(
            $solicitud,
            $request->user(),
            $request->validated(),
            $request->file('adjuntos', [])
        );

        return response()->json([
            'message' => 'Solicitud actualizada correctamente.',
            'data' => new SolicitudResource($solicitud),
        ]);
    }

    public function asignar(AsignarTecnicoRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('assign', $solicitud);

        $tecnico = User::findOrFail($request->integer('tecnico_id'));
        $actualizada = $this->solicitudService->asignarTecnico(
            $solicitud,
            $request->user(),
            $tecnico,
            $request->input('motivo')
        );

        return response()->json([
            'message' => 'Técnico asignado correctamente.',
            'data' => new SolicitudResource($actualizada),
        ]);
    }

    public function cambiarPrioridad(CambiarPrioridadRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('changePriority', $solicitud);

        $prioridad = Prioridad::findOrFail($request->integer('prioridad_id'));
        $actualizada = $this->solicitudService->cambiarPrioridad(
            $solicitud,
            $request->user(),
            $prioridad,
            $request->input('motivo')
        );

        return response()->json([
            'message' => 'Prioridad actualizada correctamente.',
            'data' => new SolicitudResource($actualizada),
        ]);
    }

    public function cambiarEstado(CambiarEstadoRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('view', $solicitud);

        $actualizada = $this->solicitudService->cambiarEstado(
            $solicitud,
            $request->user(),
            $request->string('estado'),
            $request->validated()
        );

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'data' => new SolicitudResource($actualizada),
        ]);
    }

    public function calificar(CalificarSolicitudRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('rate', $solicitud);

        $actualizada = $this->solicitudService->calificar(
            $solicitud,
            $request->user(),
            $request->integer('calificacion'),
            $request->input('comentario_calificacion')
        );

        return response()->json([
            'message' => 'Calificación registrada correctamente.',
            'data' => new SolicitudResource($actualizada),
        ]);
    }

    public function posiblesDuplicados(Request $request): JsonResponse
    {
        $request->validate([
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'ubicacion_id' => ['required', 'integer', 'exists:ubicaciones,id'],
        ]);

        $duplicados = $this->solicitudService->posiblesDuplicados(
            $request->integer('categoria_id'),
            $request->integer('ubicacion_id')
        );

        return response()->json([
            'data' => $duplicados->map(fn ($s) => [
                'id' => $s->id,
                'codigo' => $s->codigo,
                'titulo' => $s->titulo,
                'estado' => $s->estado->nombre,
            ]),
        ]);
    }

    public function tecnicosDisponibles(): JsonResponse
    {
        Gate::authorize('ver-panel-supervisor');

        $tecnicos = User::query()
            ->whereHas('role', fn ($q) => $q->where('nombre', Role::TECNICO))
            ->where('activo', true)
            ->withCount(['solicitudesAsignadas as carga_abierta' => fn ($q) => $q->noFinalizadas()])
            ->orderBy('carga_abierta')
            ->get(['id', 'name', 'email']);

        return response()->json(['data' => $tecnicos]);
    }
}
