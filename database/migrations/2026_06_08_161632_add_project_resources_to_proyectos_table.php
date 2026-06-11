<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('proyectos', function (Blueprint $table) {

            /*
             |--------------------------------------------------------------------------
             | Documentación General
             |--------------------------------------------------------------------------
             */

            $table->string('wiki_url')
                ->nullable();
            $table->string('manual_tecnico')
                ->nullable();
            $table->string('manual_usuario')
                ->nullable();

            /*
             |--------------------------------------------------------------------------
             | Despliegue
             |--------------------------------------------------------------------------
             */

            $table->string('deploy_produccion')
                ->nullable();
            $table->string('deploy_desarrollo')
                ->nullable();
            $table->string('deploy_qa')
                ->nullable();

            /*
             |--------------------------------------------------------------------------
             | Promoción
             |--------------------------------------------------------------------------
             */

            $table->string('imagen_promocional')
                ->nullable();
            $table->string('video_url')
                ->nullable();
            $table->string('video_local')
                ->nullable();

            /*
             |--------------------------------------------------------------------------
             | Gantt
             |--------------------------------------------------------------------------
             */

            $table->string('gantt_url')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proyectos', function (Blueprint $table) {

            $table->dropColumn([

                'wiki_url',
                'manual_tecnico',
                'manual_usuario',

                'deploy_produccion',
                'deploy_desarrollo',
                'deploy_qa',

                'imagen_promocional',
                'video_url',
                'video_local',

                'gantt_url',

            ]);
        });
    }
};
