<?php

use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Categorias\Pages\ManageCategorias;
use App\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Models\Categoria;
use App\Models\Grupo;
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

test('una lista sin nada lo dice, y una búsqueda sin resultados dice otra cosa', function (string $lista, string $vacia, Closure $crear) {
    Livewire::test($lista)
        ->assertSee($vacia)
        ->assertDontSee('Quitar la búsqueda y los filtros');

    $registro = $crear();

    Livewire::test($lista)
        ->searchTable('zzz')
        ->assertSee(['No hay resultados', 'Quitar la búsqueda y los filtros'])
        ->assertDontSee($vacia)
        ->callAction([['name' => 'verTodo', 'context' => ['table' => true]]])
        ->assertCanSeeTableRecords([$registro])
        ->assertDontSee('No hay resultados');
})->with([
    'grupos' => [ListGrupos::class, 'Todavía no hay grupos', fn () => Grupo::create(['nombre' => 'Web'])],
    'proyectos' => [ListProyectos::class, 'Todavía no hay proyectos', fn () => Proyecto::create(['user_id' => test()->ana->id, 'nombre' => 'Agenda'])],
]);

test('las categorías también distinguen los dos casos', function () {
    Livewire::test(ManageCategorias::class)->searchTable('zzz')->assertSee('No hay resultados');

    Categoria::query()->delete();
    Livewire::test(ManageCategorias::class)->assertSee('Todavía no hay categorías');
});

test('«Seguimiento» se abre filtrado, pero sin tareas no culpa a los filtros', function () {
    Livewire::test(Seguimiento::class)->assertSee('Todavía no hay tareas')->assertDontSee('Quitar la búsqueda y los filtros');

    $hecha = RoadmapItem::create([
        'proyecto_id' => Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda'])->id,
        'titulo' => 'Hecha',
        'estado' => 'completado',
    ]);

    Livewire::test(Seguimiento::class)
        ->assertSee('Quitar la búsqueda y los filtros')
        ->assertDontSee('Todavía no hay tareas')
        ->callAction([['name' => 'verTodo', 'context' => ['table' => true]]])
        ->assertCanSeeTableRecords([$hecha]);
});

test('sin proyectos propios se invita a crear uno o a mirar los demás', function () {
    Proyecto::create(['user_id' => $this->jefe->id, 'nombre' => 'Ajeno']);
    $this->actingAs($this->ana);

    Livewire::test(ListProyectos::class)
        ->assertSee(['Todavía no participas en ningún proyecto', '«Todos los proyectos»'])
        ->set('activeTab', 'todos')
        ->assertSee('Ajeno')
        ->assertDontSee('Todavía no participas');
});
