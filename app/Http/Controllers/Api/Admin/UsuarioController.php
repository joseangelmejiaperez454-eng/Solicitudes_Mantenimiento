<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min(max((int) $request->input('per_page', 15), 1), 25);

        $query = User::query()->with('role');

        if ($request->filled('role_id')) {
            $query->where('role_id', (int) $request->input('role_id'));
        }

        if ($request->has('activo') && $request->input('activo') !== '') {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('buscar')) {
            $termino = '%'.trim((string) $request->input('buscar')).'%';
            $query->where(function ($q) use ($termino) {
                $q->where('name', 'like', $termino)
                    ->orWhere('email', 'like', $termino);
            });
        }

        return UserResource::collection($query->orderBy('name')->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $usuario = $this->usuarioService->crear($request->validated());

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'data' => new UserResource($usuario),
        ], 201);
    }

    public function show(User $usuario): UserResource
    {
        Gate::authorize('view', $usuario);

        return new UserResource($usuario->load('role'));
    }

    public function update(UpdateUserRequest $request, User $usuario): JsonResponse
    {
        Gate::authorize('update', $usuario);

        $actualizado = $this->usuarioService->actualizar($usuario, $request->user(), $request->validated());

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'data' => new UserResource($actualizado),
        ]);
    }
}
