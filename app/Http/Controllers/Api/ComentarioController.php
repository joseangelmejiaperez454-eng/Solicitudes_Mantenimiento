<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solicitud\StoreComentarioRequest;
use App\Http\Resources\ComentarioResource;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ComentarioController extends Controller
{
    public function __construct(
        private readonly SolicitudService $solicitudService
    ) {}

    public function store(StoreComentarioRequest $request, Solicitud $solicitud): JsonResponse
    {
        Gate::authorize('comment', $solicitud);

        $comentario = $this->solicitudService->agregarComentario(
            $solicitud,
            $request->user(),
            $request->string('contenido'),
            $request->boolean('es_interno', false),
            $request->file('adjuntos', [])
        );

        return response()->json([
            'message' => 'Comentario publicado correctamente.',
            'data' => new ComentarioResource($comentario),
        ], 201);
    }
}
