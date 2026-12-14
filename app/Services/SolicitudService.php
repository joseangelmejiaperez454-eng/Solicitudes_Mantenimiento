<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Adjunto;
use App\Models\Comentario;
use App\Models\Estado;
use App\Models\HistorialSolicitud;
use App\Models\Prioridad;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\SolicitudNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class SolicitudService
{
    public const MAX_ADJUNTOS = 3;

    /**
     * Matriz de transiciones válidas (SRS Sección 4.2).
     *
     * @var array<string, list<string>>
     */
    public const TRANSICIONES_VALIDAS = [
        Estado::SLUG_PENDIENTE => [Estado::SLUG_ASIGNADA, Estado::SLUG_CANCELADA],
        Estado::SLUG_ASIGNADA => [Estado::SLUG_EN_PROCESO, Estado::SLUG_PENDIENTE, Estado::SLUG_CANCELADA],
        Estado::SLUG_EN_PROCESO => [Estado::SLUG_EN_ESPERA, Estado::SLUG_RESUELTA, Estado::SLUG_CANCELADA],
        Estado::SLUG_EN_ESPERA => [Estado::SLUG_EN_PROCESO, Estado::SLUG_CANCELADA],
        Estado::SLUG_RESUELTA => [Estado::SLUG_CERRADA, Estado::SLUG_EN_PROCESO],
        Estado::SLUG_CERRADA => [],
        Estado::SLUG_CANCELADA => [],
    ];

    public function generarCodigo(): string
    {
        $anio = now()->format('Y');
        $prefijo = "MNT-{$anio}-";

        $ultimoCodigo = Solicitud::withTrashed()
            ->where('codigo', 'like', "{$prefijo}%")
            ->lockForUpdate()
            ->orderByDesc('codigo')
            ->value('codigo');

        $consecutivo = $ultimoCodigo
            ? ((int) Str::afterLast($ultimoCodigo, '-')) + 1
            : 1;

        return $prefijo.str_pad((string) $consecutivo, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, UploadedFile>  $archivos
     */
    public function crear(User $actor, array $datos, array $archivos = []): Solicitud
    {
        if (count($archivos) > self::MAX_ADJUNTOS) {
            throw new ReglaNegocioException('Solo se permiten como máximo 3 archivos adjuntos por solicitud.');
        }

        return DB::transaction(function () use ($actor, $datos, $archivos) {
            $solicitante = $actor;
            $registradaPorId = null;

            if ($actor->esSupervisor() && ! empty($datos['solicitante_id']) && (int) $datos['solicitante_id'] !== $actor->id) {
                $solicitante = User::with('role')->findOrFail($datos['solicitante_id']);
                if (! $solicitante->activo || ! $solicitante->esSolicitante()) {
                    throw new ReglaNegocioException('El solicitante seleccionado debe estar activo y tener rol Solicitante.');
                }
                $registradaPorId = $actor->id;
            }

            $prioridadMedia = Prioridad::where('nombre', Prioridad::MEDIA)->firstOrFail();
            $prioridadSugerida = ! empty($datos['prioridad_sugerida_id'])
                ? Prioridad::where('activa', true)->findOrFail($datos['prioridad_sugerida_id'])
                : $prioridadMedia;

            // RN-05: La prioridad del Solicitante es sugerida; el Supervisor puede fijar la definitiva.
            $prioridadVigente = ($actor->esSupervisor() && ! empty($datos['prioridad_id']))
                ? Prioridad::where('activa', true)->findOrFail($datos['prioridad_id'])
                : $prioridadSugerida;

            $estadoPendiente = Estado::porSlug(Estado::SLUG_PENDIENTE);
            $ahora = now();

            $solicitud = Solicitud::create([
                'codigo' => $this->generarCodigo(),
                'solicitante_id' => $solicitante->id,
                'registrada_por_id' => $registradaPorId,
                'categoria_id' => $datos['categoria_id'],
                'ubicacion_id' => $datos['ubicacion_id'],
                'prioridad_id' => $prioridadVigente->id,
                'prioridad_sugerida_id' => $prioridadSugerida->id,
                'estado_id' => $estadoPendiente->id,
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'fecha_limite' => $ahora->copy()->addHours($prioridadVigente->horas_limite),
            ]);

            $this->guardarAdjuntos($solicitud, $actor, $archivos);

            $nota = $registradaPorId !== null
                ? "Creada por {$actor->name} en nombre de {$solicitante->name}"
                : 'Solicitud registrada por el solicitante';

            $this->registrarHistorial(
                $solicitud,
                $actor,
                'Creada',
                null,
                $estadoPendiente->nombre,
                $nota
            );

            $this->notificarSupervisores(
                $solicitud,
                'Nueva solicitud registrada',
                "Se ha registrado la solicitud {$solicitud->codigo}.",
                'solicitud_creada'
            );

            if ($registradaPorId !== null) {
                $solicitante->notify(new SolicitudNotification(
                    $solicitud,
                    'Solicitud registrada a su nombre',
                    "El supervisor {$actor->name} registró la solicitud {$solicitud->codigo} a su nombre.",
                    'solicitud_creada_por_supervisor'
                ));
            }

            return $solicitud->load(['solicitante', 'categoria', 'ubicacion', 'prioridad', 'prioridadSugerida', 'estado', 'adjuntos']);
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, UploadedFile>  $archivos
     */
    public function editarPendiente(Solicitud $solicitud, User $actor, array $datos, array $archivos = []): Solicitud
    {
        $solicitud->loadMissing('estado');

        if ($solicitud->estado->slug !== Estado::SLUG_PENDIENTE) {
            throw new ReglaNegocioException('Solo se puede editar una solicitud mientras esté en estado Pendiente.');
        }

        $existentes = $solicitud->adjuntos()->count();
        if ($existentes + count($archivos) > self::MAX_ADJUNTOS) {
            throw new ReglaNegocioException('Una solicitud no puede superar los 3 archivos adjuntos.');
        }

        return DB::transaction(function () use ($solicitud, $actor, $datos, $archivos) {
            $solicitud->fill(array_intersect_key($datos, array_flip([
                'titulo',
                'descripcion',
                'categoria_id',
                'ubicacion_id',
                'prioridad_sugerida_id',
            ])));
            $solicitud->save();

            $this->guardarAdjuntos($solicitud, $actor, $archivos);

            $this->registrarHistorial(
                $solicitud,
                $actor,
                'Edición',
                null,
                null,
                'Información de la solicitud actualizada mientras estaba Pendiente.'
            );

            return $solicitud->fresh(['solicitante', 'categoria', 'ubicacion', 'prioridad', 'prioridadSugerida', 'estado', 'adjuntos']);
        });
    }

    public function asignarTecnico(Solicitud $solicitud, User $supervisor, User $tecnico, ?string $motivo = null): Solicitud
    {
        $solicitud->loadMissing(['estado', 'tecnico']);
        $tecnico->loadMissing('role');

        if ($solicitud->estado->es_final) {
            throw new ReglaNegocioException('No se puede asignar un técnico a una solicitud cerrada o cancelada.');
        }

        // RN-04: Una solicitud tiene como máximo un técnico, activo y con rol Técnico.
        if (! $tecnico->activo || ! $tecnico->esTecnico()) {
            throw new ReglaNegocioException('El usuario seleccionado debe estar activo y tener rol Técnico.');
        }

        $esReasignacion = $solicitud->tecnico_id !== null && $solicitud->tecnico_id !== $tecnico->id;
        if ($esReasignacion && blank($motivo)) {
            throw new ReglaNegocioException('Debe indicar el motivo al reasignar un técnico.');
        }

        return DB::transaction(function () use ($solicitud, $supervisor, $tecnico, $motivo, $esReasignacion) {
            $tecnicoAnterior = $solicitud->tecnico?->name;
            $estadoAnterior = $solicitud->estado->nombre;
            $estadoAsignada = Estado::porSlug(Estado::SLUG_ASIGNADA);

            $solicitud->tecnico_id = $tecnico->id;

            if ($solicitud->estado->slug === Estado::SLUG_PENDIENTE) {
                $solicitud->estado_id = $estadoAsignada->id;
                $solicitud->asignada_at = now();
            }

            $solicitud->save();

            $evento = $esReasignacion ? 'Reasignación' : 'Asignación';
            $nota = $motivo ?: "Asignada al técnico {$tecnico->name}";

            $this->registrarHistorial(
                $solicitud,
                $supervisor,
                $evento,
                $tecnicoAnterior ?? $estadoAnterior,
                $tecnico->name,
                $nota
            );

            $tecnico->notify(new SolicitudNotification(
                $solicitud,
                $esReasignacion ? 'Solicitud reasignada' : 'Nueva solicitud asignada',
                "Se te ha asignado la solicitud {$solicitud->codigo}.",
                'solicitud_asignada'
            ));

            if (! $esReasignacion) {
                $solicitud->solicitante->notify(new SolicitudNotification(
                    $solicitud,
                    'Tu solicitud fue asignada',
                    "La solicitud {$solicitud->codigo} fue asignada al técnico {$tecnico->name}.",
                    'cambio_estado'
                ));
            }

            return $solicitud->fresh(['solicitante', 'tecnico', 'categoria', 'ubicacion', 'prioridad', 'estado']);
        });
    }

    public function cambiarPrioridad(Solicitud $solicitud, User $supervisor, Prioridad $nuevaPrioridad, ?string $motivo = null): Solicitud
    {
        $solicitud->loadMissing(['estado', 'prioridad']);

        if ($solicitud->estado->es_final) {
            throw new ReglaNegocioException('No se puede modificar la prioridad de una solicitud finalizada.');
        }

        if (! $nuevaPrioridad->activa) {
            throw new ReglaNegocioException('La prioridad seleccionada no está activa.');
        }

        return DB::transaction(function () use ($solicitud, $supervisor, $nuevaPrioridad, $motivo) {
            $anterior = $solicitud->prioridad->nombre;

            // RN-02: Fecha límite = fecha de creación + horas de la prioridad.
            $solicitud->prioridad_id = $nuevaPrioridad->id;
            $solicitud->fecha_limite = $solicitud->created_at->copy()->addHours($nuevaPrioridad->horas_limite);
            // HU-29: Al recalcular fecha límite, se reinician alertas pendientes.
            $solicitud->alerta_por_vencer_at = null;
            $solicitud->alerta_vencida_at = null;
            $solicitud->save();

            $this->registrarHistorial(
                $solicitud,
                $supervisor,
                'Cambio de prioridad',
                $anterior,
                $nuevaPrioridad->nombre,
                $motivo ?? "Prioridad actualizada a {$nuevaPrioridad->nombre} ({$nuevaPrioridad->horas_limite} h)"
            );

            return $solicitud->fresh(['prioridad', 'estado']);
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function cambiarEstado(Solicitud $solicitud, ?User $actor, string $nuevoSlug, array $datos = []): Solicitud
    {
        $solicitud->loadMissing(['estado', 'solicitante', 'tecnico']);
        $slugActual = $solicitud->estado->slug;

        if ($solicitud->estado->es_final) {
            throw new ReglaNegocioException('La solicitud se encuentra en un estado final y no puede modificarse.');
        }

        $permitidos = self::TRANSICIONES_VALIDAS[$slugActual] ?? [];
        if (! in_array($nuevoSlug, $permitidos, true)) {
            throw new ReglaNegocioException("Transición no permitida de '{$solicitud->estado->nombre}' hacia '{$nuevoSlug}'.");
        }

        $this->validarPermisoYReglasTransicion($solicitud, $actor, $slugActual, $nuevoSlug, $datos);

        return DB::transaction(function () use ($solicitud, $actor, $slugActual, $nuevoSlug, $datos) {
            $estadoAnterior = $solicitud->estado;
            $estadoNuevo = Estado::porSlug($nuevoSlug);
            $nota = $datos['motivo'] ?? null;
            $evento = 'Cambio de estado';

            switch ($nuevoSlug) {
                case Estado::SLUG_EN_PROCESO:
                    if ($slugActual === Estado::SLUG_RESUELTA) {
                        $solicitud->resuelta_at = null;
                        $evento = 'Reapertura';
                    }
                    break;

                case Estado::SLUG_PENDIENTE:
                    // Técnico devuelve solicitud Asignada que no inició, o Supervisor desasigna
                    $solicitud->tecnico_id = null;
                    $solicitud->asignada_at = null;
                    $evento = 'Devolución a Pendiente';
                    break;

                case Estado::SLUG_RESUELTA:
                    $solicitud->solucion = $datos['solucion'];
                    $solicitud->resuelta_at = now();
                    $evento = 'Resolución';
                    $nota = $datos['solucion'];
                    break;

                case Estado::SLUG_CERRADA:
                    $solicitud->cerrada_at = now();
                    $evento = $actor === null ? 'Cierre automático' : 'Cierre confirmado';
                    $nota = $actor === null
                        ? 'Cierre automático tras 3 días sin respuesta del solicitante.'
                        : ($datos['motivo'] ?? 'Cierre confirmado por el solicitante.');
                    break;

                case Estado::SLUG_CANCELADA:
                    $solicitud->cerrada_at = now();
                    $evento = 'Cancelación';
                    if (! empty($datos['codigo_duplicada'])) {
                        $original = Solicitud::where('codigo', $datos['codigo_duplicada'])->first();
                        if (! $original) {
                            throw new ReglaNegocioException("No existe una solicitud con el código {$datos['codigo_duplicada']}.");
                        }
                        $nota = trim(($nota ?? '')." (Duplicada de {$original->codigo})");
                    }
                    break;
            }

            $solicitud->estado_id = $estadoNuevo->id;
            $solicitud->save();

            $this->registrarHistorial(
                $solicitud,
                $actor,
                $evento,
                $estadoAnterior->nombre,
                $estadoNuevo->nombre,
                $nota
            );

            $this->enviarNotificacionesTransicion($solicitud, $actor, $nuevoSlug, $evento, $nota);

            return $solicitud->fresh(['solicitante', 'tecnico', 'categoria', 'ubicacion', 'prioridad', 'estado']);
        });
    }

    public function calificar(Solicitud $solicitud, User $solicitante, int $calificacion, ?string $comentario = null): Solicitud
    {
        $solicitud->loadMissing('estado');

        if ((int) $solicitud->solicitante_id !== $solicitante->id) {
            throw new ReglaNegocioException('Solo el solicitante dueño puede calificar la solicitud.', 403);
        }

        if ($solicitud->estado->slug !== Estado::SLUG_CERRADA) {
            throw new ReglaNegocioException('Solo se pueden calificar solicitudes cerradas.');
        }

        if ($solicitud->calificacion !== null) {
            throw new ReglaNegocioException('Esta solicitud ya fue calificada.');
        }

        $cierreAutomatico = $solicitud->historial()
            ->where('evento', 'Cierre automático')
            ->exists();

        if ($cierreAutomatico) {
            throw new ReglaNegocioException('No se puede calificar una solicitud cerrada automáticamente.');
        }

        $solicitud->calificacion = $calificacion;
        $solicitud->comentario_calificacion = $comentario;
        $solicitud->save();

        return $solicitud;
    }

    /**
     * @return Collection<int, Solicitud>
     */
    public function posiblesDuplicados(int $categoriaId, int $ubicacionId): Collection
    {
        return Solicitud::query()
            ->with('estado:id,nombre,slug')
            ->noFinalizadas()
            ->where('categoria_id', $categoriaId)
            ->where('ubicacion_id', $ubicacionId)
            ->orderByDesc('created_at')
            ->limit(3)
            ->get(['id', 'codigo', 'titulo', 'estado_id', 'created_at']);
    }

    /**
     * @param  array<int, UploadedFile>  $archivos
     */
    public function agregarComentario(
        Solicitud $solicitud,
        User $actor,
        string $contenido,
        bool $esInterno = false,
        array $archivos = []
    ): Comentario {
        $solicitud->loadMissing('estado');

        if ($solicitud->estado->es_final) {
            throw new ReglaNegocioException('No se pueden agregar comentarios en solicitudes cerradas o canceladas.');
        }

        if ($esInterno && $actor->esSolicitante()) {
            throw new ReglaNegocioException('Un solicitante no puede crear comentarios internos.', 403);
        }

        if (count($archivos) > self::MAX_ADJUNTOS) {
            throw new ReglaNegocioException('Solo se permiten como máximo 3 archivos adjuntos por comentario.');
        }

        return DB::transaction(function () use ($solicitud, $actor, $contenido, $esInterno, $archivos) {
            $comentario = Comentario::create([
                'solicitud_id' => $solicitud->id,
                'user_id' => $actor->id,
                'contenido' => $contenido,
                'es_interno' => $esInterno,
            ]);

            $this->guardarAdjuntos($solicitud, $actor, $archivos, $comentario->id);

            if (! $esInterno && $actor->id !== $solicitud->solicitante_id) {
                $solicitud->solicitante->notify(new SolicitudNotification(
                    $solicitud,
                    'Nuevo comentario en tu solicitud',
                    "{$actor->name} comentó en la solicitud {$solicitud->codigo}.",
                    'nuevo_comentario'
                ));
            }

            return $comentario->load(['user:id,name', 'adjuntos']);
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function validarPermisoYReglasTransicion(
        Solicitud $solicitud,
        ?User $actor,
        string $slugActual,
        string $nuevoSlug,
        array $datos
    ): void {
        // Sistema (cierre automático)
        if ($actor === null) {
            if (! ($slugActual === Estado::SLUG_RESUELTA && $nuevoSlug === Estado::SLUG_CERRADA)) {
                throw new ReglaNegocioException('Transición automática no permitida.');
            }

            return;
        }

        $esDueno = (int) $solicitud->solicitante_id === $actor->id;
        $esTecnicoAsignado = (int) $solicitud->tecnico_id === $actor->id;
        $esSupervisor = $actor->esSupervisor();

        $autorizado = match (true) {
            $slugActual === Estado::SLUG_PENDIENTE && $nuevoSlug === Estado::SLUG_CANCELADA => $esDueno || $esSupervisor,
            $nuevoSlug === Estado::SLUG_CANCELADA => $esSupervisor,
            $slugActual === Estado::SLUG_ASIGNADA && $nuevoSlug === Estado::SLUG_EN_PROCESO => $esTecnicoAsignado,
            $slugActual === Estado::SLUG_ASIGNADA && $nuevoSlug === Estado::SLUG_PENDIENTE => $esTecnicoAsignado || $esSupervisor,
            $slugActual === Estado::SLUG_EN_PROCESO && $nuevoSlug === Estado::SLUG_EN_ESPERA => $esTecnicoAsignado || $esSupervisor,
            $slugActual === Estado::SLUG_EN_ESPERA && $nuevoSlug === Estado::SLUG_EN_PROCESO => $esTecnicoAsignado || $esSupervisor,
            $slugActual === Estado::SLUG_EN_PROCESO && $nuevoSlug === Estado::SLUG_RESUELTA => $esTecnicoAsignado,
            $slugActual === Estado::SLUG_RESUELTA && $nuevoSlug === Estado::SLUG_CERRADA => $esDueno,
            $slugActual === Estado::SLUG_RESUELTA && $nuevoSlug === Estado::SLUG_EN_PROCESO => $esDueno,
            default => false,
        };

        if (! $autorizado) {
            throw new ReglaNegocioException('No tiene permisos para ejecutar esta transición de estado.', 403);
        }

        // Validaciones obligatorias por transición
        if (in_array($nuevoSlug, [Estado::SLUG_EN_ESPERA, Estado::SLUG_PENDIENTE], true) && blank($datos['motivo'] ?? null)) {
            throw new ReglaNegocioException('Debe indicar un motivo para realizar este cambio de estado.');
        }

        if ($slugActual === Estado::SLUG_RESUELTA && $nuevoSlug === Estado::SLUG_EN_PROCESO && blank($datos['motivo'] ?? null)) {
            throw new ReglaNegocioException('Debe indicar el motivo para reabrir la solicitud.');
        }

        if ($nuevoSlug === Estado::SLUG_CANCELADA) {
            $motivo = trim((string) ($datos['motivo'] ?? ''));
            $minLen = $esSupervisor ? 10 : 3;
            if (mb_strlen($motivo) < $minLen) {
                throw new ReglaNegocioException("Debe indicar un motivo de al menos {$minLen} caracteres para cancelar.");
            }
        }

        if ($nuevoSlug === Estado::SLUG_RESUELTA) {
            $solucion = trim((string) ($datos['solucion'] ?? ''));
            if (mb_strlen($solucion) < 20) {
                throw new ReglaNegocioException('La descripción de la solución debe tener al menos 20 caracteres.');
            }
        }
    }

    /**
     * @param  array<int, UploadedFile>  $archivos
     */
    private function guardarAdjuntos(Solicitud $solicitud, User $actor, array $archivos, ?int $comentarioId = null): void
    {
        foreach ($archivos as $archivo) {
            $ruta = $archivo->store("adjuntos/{$solicitud->id}", 'local');

            Adjunto::create([
                'solicitud_id' => $solicitud->id,
                'comentario_id' => $comentarioId,
                'user_id' => $actor->id,
                'nombre_original' => $archivo->getClientOriginalName(),
                'ruta' => $ruta,
                'mime_type' => $archivo->getMimeType() ?? 'application/octet-stream',
                'tamano' => $archivo->getSize() ?: 0,
            ]);
        }
    }

    private function registrarHistorial(
        Solicitud $solicitud,
        ?User $actor,
        string $evento,
        ?string $valorAnterior,
        ?string $valorNuevo,
        ?string $nota
    ): void {
        HistorialSolicitud::create([
            'solicitud_id' => $solicitud->id,
            'user_id' => $actor?->id,
            'evento' => $evento,
            'valor_anterior' => $valorAnterior,
            'valor_nuevo' => $valorNuevo,
            'nota' => $nota,
            'created_at' => now(),
        ]);
    }

    private function notificarSupervisores(Solicitud $solicitud, string $titulo, string $mensaje, string $tipo): void
    {
        $supervisores = User::whereHas('role', fn ($q) => $q->where('nombre', Role::SUPERVISOR))
            ->where('activo', true)
            ->get();

        if ($supervisores->isNotEmpty()) {
            Notification::send($supervisores, new SolicitudNotification($solicitud, $titulo, $mensaje, $tipo));
        }
    }

    private function enviarNotificacionesTransicion(
        Solicitud $solicitud,
        ?User $actor,
        string $nuevoSlug,
        string $evento,
        ?string $nota
    ): void {
        // Notificar al solicitante cuando cambia el estado (si no fue él mismo quien lo cambió)
        if ($actor === null || $actor->id !== $solicitud->solicitante_id) {
            $solicitud->solicitante->notify(new SolicitudNotification(
                $solicitud,
                "Actualización de solicitud: {$evento}",
                "Tu solicitud {$solicitud->codigo} cambió a estado {$solicitud->estado->nombre}.",
                'cambio_estado'
            ));
        }

        // Si el técnico devolvió a Pendiente, notificar a supervisores
        if ($nuevoSlug === Estado::SLUG_PENDIENTE) {
            $this->notificarSupervisores(
                $solicitud,
                'Solicitud devuelta a Pendiente',
                "La solicitud {$solicitud->codigo} fue devuelta a Pendiente. Motivo: {$nota}",
                'solicitud_devuelta'
            );
        }

        // Si se reabrió, notificar al técnico asignado
        if ($nuevoSlug === Estado::SLUG_EN_PROCESO && $actor?->id === $solicitud->solicitante_id && $solicitud->tecnico) {
            $solicitud->tecnico->notify(new SolicitudNotification(
                $solicitud,
                'Solicitud reabierta por el solicitante',
                "La solicitud {$solicitud->codigo} fue reabierta. Motivo: {$nota}",
                'solicitud_reabierta'
            ));
        }

        // Si supervisor canceló y había técnico asignado, notificar al técnico
        if ($nuevoSlug === Estado::SLUG_CANCELADA && $solicitud->tecnico && $actor?->id !== $solicitud->tecnico_id) {
            $solicitud->tecnico->notify(new SolicitudNotification(
                $solicitud,
                'Solicitud cancelada',
                "La solicitud {$solicitud->codigo} fue cancelada. Motivo: {$nota}",
                'solicitud_cancelada'
            ));
        }
    }
}
