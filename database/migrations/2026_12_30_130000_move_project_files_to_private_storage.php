<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Los archivos de los proyectos dejan la carpeta pública. La ruta guardada
 * en la base de datos no cambia, solo el disco.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->mover('public', 'archivos');
    }

    public function down(): void
    {
        $this->mover('archivos', 'public');
    }

    private function mover(string $origen, string $destino): void
    {
        foreach (Storage::disk($origen)->allFiles('proyectos') as $ruta) {
            if (Storage::disk($destino)->exists($ruta)) {
                continue;
            }

            Storage::disk($destino)->writeStream($ruta, Storage::disk($origen)->readStream($ruta));

            if (Storage::disk($destino)->size($ruta) === Storage::disk($origen)->size($ruta)) {
                Storage::disk($origen)->delete($ruta);
            }
        }
    }
};
