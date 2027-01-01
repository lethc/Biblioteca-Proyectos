<?php

use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create();
    $this->jefe = tap(User::factory()->create())->syncRoles('admin');
    $this->actingAs($this->jefe);
});

test('sin proyectos se invita a crear uno, y una búsqueda sin resultados dice otra cosa', function () {
    Livewire::test(ListProyectos::class)
        ->assertSee('Todavía no hay proyectos')
        ->assertDontSee('Quitar la búsqueda y los filtros');

    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);

    Livewire::test(ListProyectos::class)
        ->set('buscar', 'zzz')
        ->assertSee(['No hay resultados', 'Quitar la búsqueda y los filtros'])
        ->assertDontSee('Todavía no hay proyectos')
        ->call('quitarFiltros')
        ->assertSee('Agenda')
        ->assertDontSee(['No hay resultados', 'Quitar filtros'])
        ->set('buscar', 'agenda')
        ->assertSee('Quitar filtros');
});

test('«Seguimiento» se abre filtrado, pero sin tareas no culpa a los filtros', function () {
    Livewire::test(Seguimiento::class)->assertSee('Todavía no hay tareas')->assertDontSee('Quitar los filtros');

    $hecha = RoadmapItem::create([
        'proyecto_id' => Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda'])->id,
        'titulo' => 'Hecha',
        'estado' => 'completado',
    ]);

    Livewire::test(Seguimiento::class)
        ->set('buscar', 'hecha')
        ->assertSee(['Nada coincide', 'Quitar los filtros'])
        ->assertDontSee('Todavía no hay tareas')
        ->call('quitarFiltros')
        ->assertSee($hecha->titulo);
});

test('sin proyectos propios se invita a crear uno o a mirar los demás', function () {
    Proyecto::create(['user_id' => $this->jefe->id, 'nombre' => 'Ajeno']);
    $this->actingAs($this->ana);

    Livewire::test(ListProyectos::class)
        ->assertSee(['Todavía no participas en ningún proyecto', '«Todos los proyectos»'])
        ->set('cuales', 'todos')
        ->assertSee('Ajeno')
        ->assertDontSee('Todavía no participas');
});
