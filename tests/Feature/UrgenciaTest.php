<?php

use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Filament\Widgets\MisEstadisticas;
use App\Filament\Widgets\MisTareas;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo('2026-06-10 15:00:00');
    $this->ana = User::factory()->create();
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Biblioteca']);
    $this->tarea = fn (string $titulo, ?string $entrega, string $estado = 'en_progreso') => RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $this->ana->id,
        'titulo' => $titulo,
        'fecha_fin' => $entrega,
        'estado' => $estado,
    ])->refresh();
    $this->actingAs($this->ana);
});

test('la entrega avisa si ya pasó o está a punto', function (string $entrega, string $estado, ?string $aviso) {
    expect(($this->tarea)('Diseño', $entrega, $estado)->avisoEntrega())->toBe($aviso);
})->with([
    ['2026-06-09', 'en_progreso', 'Atrasada'],
    ['2026-06-10', 'pendiente', 'Es hoy'],
    ['2026-06-11', 'pausado', 'Es mañana'],
    ['2026-06-12', 'en_progreso', null],
    ['2026-06-09', 'completado', null],
    ['2026-06-10', 'cancelado', null],
]);

test('las tareas salen por urgencia y las cerradas al final', function () {
    $cerrada = ($this->tarea)('Cerrada', '2026-06-01', 'completado');
    $sinFecha = ($this->tarea)('Sin fecha', null);
    $despues = ($this->tarea)('Después', '2026-06-20', 'pendiente');
    $atrasada = ($this->tarea)('Tarde', '2026-06-05', 'pausado');
    $orden = [$atrasada, $despues, $sinFecha, $cerrada];

    Livewire::test(MisTareas::class)
        ->assertCanSeeTableRecords($orden, inOrder: true)
        ->assertSee('Atrasada')
        ->sortTable('titulo')
        ->assertCanSeeTableRecords([$cerrada, $despues, $sinFecha, $atrasada], inOrder: true);

    Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id])
        ->assertCanSeeTableRecords($orden, inOrder: true)
        ->assertSee('Atrasadas: 1');

    Livewire::test(MisEstadisticas::class)->assertSee('1 atrasada')->assertSee('Tareas por hacer');
});
