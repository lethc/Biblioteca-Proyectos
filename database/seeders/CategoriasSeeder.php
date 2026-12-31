<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

/**
 * Una lista para empezar, que el administrador cambia desde el panel.
 */
class CategoriasSeeder extends Seeder
{
    public function run(): void
    {
        // Si ya hay categorías, no se recuperan las que alguien borró o renombró.
        if (Categoria::exists()) {
            return;
        }

        foreach ([
            ['Prácticas', 'Proyectos hechos durante las prácticas.', '#0EA5E9'],
            ['Cliente', 'Trabajos encargados por un cliente.', '#00D084'],
            ['Producto interno', 'Herramientas y productos propios de Devioz.', '#A855F7'],
            ['Investigación', 'Pruebas de ideas y tecnologías nuevas.', '#EAB308'],
            ['Formación', 'Cursos, guías y material para aprender.', '#F97316'],
        ] as [$nombre, $descripcion, $color]) {
            Categoria::create(compact('nombre', 'descripcion', 'color'));
        }
    }
}
