<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Prioridad;
use App\Models\Role;
use App\Models\Ubicacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CatalogoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $soloActivos = ! $request->boolean('incluir_inactivos');

        $categorias = Categoria::when($soloActivos, fn ($q) => $q->where('activa', true))
            ->orderBy('nombre')
            ->get();

        $ubicaciones = Ubicacion::when($soloActivos, fn ($q) => $q->where('activa', true))
            ->orderBy('nombre')
            ->get();

        $prioridades = Prioridad::when($soloActivos, fn ($q) => $q->where('activa', true))
            ->orderBy('nivel')
            ->get();

        $estados = Estado::orderBy('orden')->get();
        $roles = Role::orderBy('id')->get();

        return response()->json([
            'categorias' => $categorias,
            'ubicaciones' => $ubicaciones,
            'prioridades' => $prioridades,
            'estados' => $estados,
            'roles' => $roles,
        ]);
    }

    public function storeCategoria(Request $request): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:categorias,nombre'],
            'activa' => ['sometimes', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ]);

        $categoria = Categoria::create($datos);

        return response()->json([
            'message' => 'Categoría creada correctamente.',
            'data' => $categoria,
        ], 201);
    }

    public function updateCategoria(Request $request, Categoria $categoria): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('categorias', 'nombre')->ignore($categoria->id)],
            'activa' => ['sometimes', 'boolean'],
        ], [
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ]);

        $categoria->update($datos);

        return response()->json([
            'message' => 'Categoría actualizada correctamente.',
            'data' => $categoria,
        ]);
    }

    public function destroyCategoria(Categoria $categoria): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        if ($categoria->solicitudes()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'La categoría está en uso por solicitudes existentes y solo puede desactivarse.',
            ], 422);
        }

        $categoria->delete();

        return response()->json(['message' => 'Categoría eliminada correctamente.']);
    }

    public function storeUbicacion(Request $request): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'activa' => ['sometimes', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la ubicación es obligatorio.',
            'parent_id.exists' => 'La ubicación padre seleccionada no existe.',
        ]);

        $ubicacion = Ubicacion::create($datos);

        return response()->json([
            'message' => 'Ubicación creada correctamente.',
            'data' => $ubicacion,
        ], 201);
    }

    public function updateUbicacion(Request $request, Ubicacion $ubicacion): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:ubicaciones,id', Rule::notIn([$ubicacion->id])],
            'activa' => ['sometimes', 'boolean'],
        ]);

        $ubicacion->update($datos);

        return response()->json([
            'message' => 'Ubicación actualizada correctamente.',
            'data' => $ubicacion,
        ]);
    }

    public function destroyUbicacion(Ubicacion $ubicacion): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        if ($ubicacion->solicitudes()->withTrashed()->exists() || $ubicacion->hijas()->exists()) {
            return response()->json([
                'message' => 'La ubicación está en uso y solo puede desactivarse.',
            ], 422);
        }

        $ubicacion->delete();

        return response()->json(['message' => 'Ubicación eliminada correctamente.']);
    }

    public function storePrioridad(Request $request): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', 'unique:prioridades,nombre'],
            'nivel' => ['required', 'integer', 'min:1', 'max:255'],
            'horas_limite' => ['required', 'integer', 'min:1'],
            'activa' => ['sometimes', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la prioridad es obligatorio.',
            'nombre.unique' => 'Ya existe una prioridad con ese nombre.',
            'horas_limite.min' => 'El plazo en horas debe ser mayor que cero.',
        ]);

        $prioridad = Prioridad::create($datos);

        return response()->json([
            'message' => 'Prioridad creada correctamente.',
            'data' => $prioridad,
        ], 201);
    }

    public function updatePrioridad(Request $request, Prioridad $prioridad): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('prioridades', 'nombre')->ignore($prioridad->id)],
            'nivel' => ['sometimes', 'required', 'integer', 'min:1', 'max:255'],
            'horas_limite' => ['sometimes', 'required', 'integer', 'min:1'],
            'activa' => ['sometimes', 'boolean'],
        ]);

        $prioridad->update($datos);

        return response()->json([
            'message' => 'Prioridad actualizada correctamente.',
            'data' => $prioridad,
        ]);
    }

    public function destroyPrioridad(Prioridad $prioridad): JsonResponse
    {
        Gate::authorize('gestionar-catalogos');

        if ($prioridad->solicitudes()->withTrashed()->exists() || $prioridad->solicitudesSugeridas()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'La prioridad está en uso y solo puede desactivarse.',
            ], 422);
        }

        $prioridad->delete();

        return response()->json(['message' => 'Prioridad eliminada correctamente.']);
    }
}
