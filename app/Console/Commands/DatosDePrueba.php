<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use Database\Seeders\DatosDePruebaSeeder;
use Illuminate\Console\Command;

class DatosDePrueba extends Command
{
    protected $signature = 'datos:prueba {--borrar : Quita los datos de prueba y no crea otros}';

    protected $description = 'Crea usuarios, proyectos y tareas inventados para probar la aplicación';

    public function handle(DatosDePruebaSeeder $datos): int
    {
        if (app()->isProduction()) {
            $this->components->error('Los datos de prueba no se pueden usar en producción: sus contraseñas están en el código.');

            return self::FAILURE;
        }

        // Volver a crearlos también quita los anteriores.
        if ($datos->usuarios()->exists()) {
            $proyectos = Proyecto::whereIn('user_id', $datos->usuarios()->select('id'))->pluck('nombre');

            $this->components->warn('Se borrarán los usuarios de prueba actuales y los proyectos que llevan:');
            $this->components->bulletList($proyectos->all());

            if (! $this->confirm('¿Continuar?', ! $this->input->isInteractive())) {
                return self::FAILURE;
            }
        }

        if ($this->option('borrar')) {
            $datos->borrar();
            $this->components->info('Datos de prueba borrados.');

            return self::SUCCESS;
        }

        $datos->run();

        $this->table(
            ['Correo', 'Nombre', 'Grupo', 'Cuenta'],
            $datos->usuarios()->with(['grupo', 'roles'])->orderBy('id')->get()->map(fn ($usuario) => [
                $usuario->email,
                $usuario->name,
                $usuario->grupo?->nombre ?? '—',
                match (true) {
                    $usuario->hasRole('admin') => 'Administrador',
                    $usuario->estaAprobado() => 'Practicante',
                    default => 'Por aprobar',
                },
            ]),
        );
        $this->components->info('Todos usan la contraseña que está en database/seeders/DatosDePruebaSeeder.php.');

        return self::SUCCESS;
    }
}
