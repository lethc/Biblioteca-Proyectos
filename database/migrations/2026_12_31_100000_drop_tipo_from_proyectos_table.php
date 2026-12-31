<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un proyecto es grupal si tiene miembros: ya no hace falta guardarlo aparte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyectos', fn (Blueprint $table) => $table->dropColumn('tipo'));
    }

    public function down(): void
    {
        Schema::table('proyectos', fn (Blueprint $table) => $table->string('tipo')->default('individual')->after('user_id'));

        DB::table('proyectos')
            ->whereIn('id', DB::table('proyecto_user')->select('proyecto_id'))
            ->update(['tipo' => 'grupal']);
    }
};
