<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adjunto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdjuntoController extends Controller
{
    public function download(Adjunto $adjunto): StreamedResponse
    {
        $adjunto->loadMissing('solicitud');
        Gate::authorize('downloadAttachment', $adjunto->solicitud);

        if (! Storage::disk('local')->exists($adjunto->ruta)) {
            abort(404, 'El archivo adjunto no fue encontrado.');
        }

        return Storage::disk('local')->download($adjunto->ruta, $adjunto->nombre_original);
    }
}
