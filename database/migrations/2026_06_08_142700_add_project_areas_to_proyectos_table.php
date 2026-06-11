<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyectos', function (Blueprint $table) {

            /*
             |--------------------------------------------------------------------------
             | Arquitectura
             |--------------------------------------------------------------------------
             */

            $table->string('arquitectura_url')
                ->nullable();

            $table->string('arquitectura_archivo')
                ->nullable();

            $table->longText('arquitectura_descripcion')
                ->nullable();

            /*
             |--------------------------------------------------------------------------
             | Frontend
             |--------------------------------------------------------------------------
             */

            $table->string('frontend_repo_url')
                ->nullable();

            $table->string('frontend_docs_url')
                ->nullable();

            $table->foreignId('frontend_responsable_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
             |--------------------------------------------------------------------------
             | Backend
             |--------------------------------------------------------------------------
             */

            $table->string('backend_repo_url')
                ->nullable();

            $table->string('backend_docs_url')
                ->nullable();

            $table->foreignId('backend_responsable_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
             |--------------------------------------------------------------------------
             | Database
             |--------------------------------------------------------------------------
             */

            $table->string('database_modelo_url')
                ->nullable();

            $table->string('database_script')
                ->nullable();

            $table->foreignId('database_responsable_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /*
             |--------------------------------------------------------------------------
             | Infraestructura
             |--------------------------------------------------------------------------
             */

            $table->string('infra_repo_url')
                ->nullable();

            $table->string('infra_docs_url')
                ->nullable();

            $table->foreignId('infra_responsable_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

        });
    }

    public function down(): void
    {
        Schema::table('proyectos', function (Blueprint $table) {

            $table->dropConstrainedForeignId('frontend_responsable_id');

            $table->dropConstrainedForeignId('backend_responsable_id');

            $table->dropConstrainedForeignId('database_responsable_id');

            $table->dropConstrainedForeignId('infra_responsable_id');

            $table->dropColumn([

                'arquitectura_url',
                'arquitectura_archivo',
                'arquitectura_descripcion',

                'frontend_repo_url',
                'frontend_docs_url',

                'backend_repo_url',
                'backend_docs_url',

                'database_modelo_url',
                'database_script',

                'infra_repo_url',
                'infra_docs_url',

            ]);

        });
    }
};
