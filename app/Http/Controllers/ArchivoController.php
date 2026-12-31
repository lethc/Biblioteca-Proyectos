<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Entrega los archivos de los proyectos y las fotos de perfil solo a quien ha iniciado sesión.
 */
class ArchivoController extends Controller
{
    /**
     * Tipos que el navegador puede abrir sin ejecutar código. El resto se descarga:
     * un HTML o un SVG subido a un proyecto actuaría con la sesión de quien lo abra.
     */
    private const SE_ABREN = [
        'application/pdf',
        'image/avif', 'image/bmp', 'image/gif', 'image/jpeg', 'image/png', 'image/webp',
        'text/plain',
        'video/mp4', 'video/ogg', 'video/quicktime', 'video/webm', 'video/x-matroska',
    ];

    public function __invoke(Request $request, string $ruta): BinaryFileResponse
    {
        abort_unless($request->user()->estaAprobado(), 403);

        $disco = Storage::disk('archivos');

        abort_if(! Str::startsWith($ruta, ['proyectos/', 'avatares/']) || Str::contains($ruta, '..'), 404);
        abort_unless($disco->exists($ruta), 404);

        $tipo = $disco->mimeType($ruta) ?: 'application/octet-stream';

        return response()
            ->file($disco->path($ruta), [
                'Content-Type' => $tipo,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ])
            ->setContentDisposition(in_array($tipo, self::SE_ABREN, true) ? 'inline' : 'attachment');
    }
}
