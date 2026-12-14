<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\HistorialSolicitudResource;
use App\Models\HistorialSolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BitacoraController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('ver-bitacora');

        $query = HistorialSolicitud::query()
            ->with([
                'solicitud:id,codigo,titulo',
                'user:id,name',
            ])
            ->orderByDesc('created_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('evento')) {
            $query->where('evento', $request->string('evento'));
        }

        if ($request->filled('solicitud_id')) {
            $query->where('solicitud_id', (int) $request->input('solicitud_id'));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->string('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->string('fecha_hasta'));
        }

        // HU-28: Páginas de 25 eventos en solo lectura.
        return HistorialSolicitudResource::collection($query->paginate(25));
    }
}
