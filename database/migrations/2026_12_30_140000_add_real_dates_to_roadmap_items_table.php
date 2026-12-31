<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuándo se empezó y se terminó cada tarea, aparte de lo previsto.
 * Las tareas anteriores quedan sin fecha: no se sabe y no se inventa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roadmap_items', function (Blueprint $table) {
            $table->date('inicio_real')->nullable()->after('fecha_fin');
            $table->date('fin_real')->nullable()->after('inicio_real');
        });
    }

    public function down(): void
    {
        Schema::table('roadmap_items', function (Blueprint $table) {
            $table->dropColumn(['inicio_real', 'fin_real']);
        });
    }
};
