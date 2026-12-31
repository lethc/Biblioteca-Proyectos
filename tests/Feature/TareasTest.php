<?php

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\GanttProyecto;
use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Widgets\MisTareas;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo('2026-06-10 15:00:00');

    $this->responsable = User::factory()->create(['name' => 'Ana']);
    $this->miembro = User::factory()->create(['name' => 'Luis']);
    $this->otro = User::factory()->create(['name' => 'Marta']);

    $this->proyecto = Proyecto::create([
        'user_id' => $this->responsable->id,
        'tipo' => 'grupal',
        'nombre' => 'Biblioteca',
    ]);
    $this->proyecto->miembros()->attach($this->miembro);

    $this->tarea = fn (array $datos = []) => RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $this->miembro->id,
        'titulo' => 'Diseñar la base',
        ...$datos,
    ])->refresh();
});

test('empezar y terminar una tarea guarda las fechas reales', function () {
    $tarea = ($this->tarea)();
    expect($tarea->estado)->toBe(Estado::Pendiente)->and($tarea->inicio_real)->toBeNull();

    $tarea->update(['estado' => 'en_progreso']);
    expect($tarea->inicio_real->toDateString())->toBe('2026-06-10')->and($tarea->fin_real)->toBeNull();

    $this->travelTo('2026-06-15 15:00:00');
    $tarea->update(['estado' => 'pausado', 'progreso' => 40]);
    $tarea->update(['estado' => 'en_progreso']);
    $tarea->update(['estado' => 'completado']);

    expect($tarea->inicio_real->toDateString())->toBe('2026-06-10')
        ->and($tarea->fin_real->toDateString())->toBe('2026-06-15')
        ->and($tarea->progreso)->toBe(100);
});

test('hoy es el día de Lima, no el del servidor', function () {
    $this->travelTo('2026-06-11 02:00:00');

    expect(($this->tarea)(['estado' => 'en_progreso'])->inicio_real->toDateString())->toBe('2026-06-10');
});

test('el progreso cambia el estado y al revés', function () {
    $tarea = ($this->tarea)();

    $tarea->update(['progreso' => 30]);
    expect($tarea->estado)->toBe(Estado::EnProgreso)->and($tarea->inicio_real)->not->toBeNull();

    $tarea->update(['progreso' => 100]);
    expect($tarea->estado)->toBe(Estado::Completado)->and($tarea->fin_real)->not->toBeNull();

    $tarea->update(['estado' => 'en_progreso', 'progreso' => 80]);
    expect($tarea->estado)->toBe(Estado::EnProgreso)->and($tarea->fin_real)->toBeNull();

    $tarea->update(['estado' => 'pendiente']);
    expect($tarea->progreso)->toBe(0)->and($tarea->inicio_real)->toBeNull();

    $tarea->update(['estado' => 'cancelado', 'progreso' => 100]);
    expect($tarea->estado)->toBe(Estado::Cancelado)->and($tarea->fin_real)->toBeNull();
});

test('editar una tarea antigua no le inventa fechas', function () {
    $tarea = ($this->tarea)();
    RoadmapItem::whereKey($tarea->id)->update(['estado' => 'completado', 'progreso' => 100]);

    $tarea->refresh()->update(['titulo' => 'Otro título']);

    expect($tarea->inicio_real)->toBeNull()->and($tarea->fin_real)->toBeNull();
});

test('una tarea se puede asignar a cualquiera del equipo y a nadie más', function () {
    $this->actingAs($this->responsable);
    $pagina = fn () => Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id]);

    $pagina()->callAction('crearTarea', ['titulo' => 'Para Luis', 'responsable_id' => $this->miembro->id])
        ->assertHasNoFormErrors();
    $pagina()->callAction('crearTarea', ['titulo' => 'Para quien la crea'])->assertHasNoFormErrors();
    $pagina()->callAction('crearTarea', ['titulo' => 'Para Marta', 'responsable_id' => $this->otro->id])
        ->assertHasFormErrors(['responsable_id']);

    expect(RoadmapItem::pluck('responsable_id', 'titulo')->all())->toBe([
        'Para Luis' => $this->miembro->id,
        'Para quien la crea' => $this->responsable->id,
    ]);
});

test('se puede editar la tarea de quien ya no está en el equipo', function () {
    $tarea = ($this->tarea)();
    $this->proyecto->miembros()->detach();
    $this->actingAs($this->responsable);

    Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id])
        ->callAction(TestAction::make(EditAction::class)->table($tarea), ['titulo' => 'Nuevo'])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make(EditAction::class)->table($tarea), ['responsable_id' => $this->responsable->id])
        ->assertHasNoFormErrors();

    expect($tarea->refresh()->titulo)->toBe('Nuevo')
        ->and($tarea->responsable_id)->toBe($this->responsable->id);
});

test('las fechas reales se corrigen a mano, sin fechas futuras ni al revés', function () {
    $tarea = ($this->tarea)(['estado' => 'en_progreso']);
    $this->actingAs($this->responsable);
    $editar = fn (array $datos) => Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id])
        ->callAction(TestAction::make(EditAction::class)->table($tarea), $datos);

    $editar(['estado' => 'completado', 'inicio_real' => '2026-06-01', 'fin_real' => '2026-06-05'])->assertHasNoFormErrors();
    expect($tarea->refresh()->inicio_real->toDateString())->toBe('2026-06-01')
        ->and($tarea->fin_real->toDateString())->toBe('2026-06-05');

    $editar(['fin_real' => '2026-05-20'])->assertHasFormErrors(['fin_real']);
    $editar(['fin_real' => '2026-07-20'])->assertHasFormErrors(['fin_real']);
    $editar(['fecha_inicio' => '2026-06-10', 'fecha_fin' => '2026-06-01'])->assertHasFormErrors(['fecha_fin']);
});

test('un practicante lleva sus tareas desde el inicio', function () {
    $tarea = ($this->tarea)();
    $this->actingAs($this->miembro);

    Livewire::test(MisTareas::class)
        ->assertCanSeeTableRecords([$tarea])
        ->callAction(TestAction::make('Actualizar')->table($tarea), ['estado' => 'pausado', 'progreso' => 50, 'inicio_real' => '2026-06-02'])
        ->assertHasNoFormErrors();
    expect($tarea->refresh()->estado)->toBe(Estado::Pausado)->and($tarea->progreso)->toBe(50);

    Livewire::test(MisTareas::class)
        ->callAction(TestAction::make('completar')->table($tarea))
        ->assertHasNoFormErrors();
    expect($tarea->refresh()->estado)->toBe(Estado::Completado)
        ->and($tarea->inicio_real->toDateString())->toBe('2026-06-02')
        ->and($tarea->fin_real->toDateString())->toBe('2026-06-10');
});

test('al completar una tarea sin empezar se pregunta cuándo se empezó', function () {
    $tarea = ($this->tarea)();
    $this->actingAs($this->miembro);

    Livewire::test(MisTareas::class)
        ->callAction(TestAction::make('completar')->table($tarea), ['inicio_real' => '2026-06-08'])
        ->assertHasNoFormErrors();

    expect($tarea->refresh()->inicio_real->toDateString())->toBe('2026-06-08');
});

test('las tareas canceladas no cuentan en el avance', function () {
    ($this->tarea)(['estado' => 'completado']);
    ($this->tarea)(['estado' => 'en_progreso', 'progreso' => 50]);
    ($this->tarea)(['estado' => 'cancelado']);

    $resumen = $this->proyecto->resumenTareas();

    expect($resumen['total'])->toBe(2)->and($resumen['avance'])->toBe(75)->and($resumen['estados']['cancelado'])->toBe(1);
});

test('el proyecto enlaza su hoja de ruta y su Gantt', function () {
    $this->actingAs($this->otro);

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->set('tab', 'roadmap')
        ->assertSee(ProyectoResource::getUrl('roadmap', ['record' => $this->proyecto]), false)
        ->assertSee(ProyectoResource::getUrl('gantt', ['record' => $this->proyecto]), false);
});

test('el Gantt coloca las tareas con fechas y avisa de las demás', function () {
    ($this->tarea)(['titulo' => 'Prevista', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-07']);
    ($this->tarea)(['titulo' => 'Solo real', 'estado' => 'en_progreso']);
    ($this->tarea)(['titulo' => 'Sin plan']);
    $this->actingAs($this->otro);

    $pagina = Livewire::test(GanttProyecto::class, ['record' => $this->proyecto->id])->assertSee('Sin plan');

    expect($pagina->get('sinFechas'))->toBe(['Sin plan'])
        ->and(collect($pagina->get('tareas'))->map(fn ($t) => [$t['name'], $t['start'], $t['end']])->all())->toBe([
            ['Prevista', '2026-06-01', '2026-06-07'],
            ['Solo real', '2026-06-10', '2026-06-10'],
        ]);

    RoadmapItem::query()->delete();
    $this->get(ProyectoResource::getUrl('gantt', ['record' => $this->proyecto]))->assertOk()->assertSee('Ninguna tarea tiene fechas');
});

test('un proyecto también se puede pausar o cancelar', function () {
    $this->actingAs($this->responsable);

    foreach (['pausado' => 'Pausado', 'cancelado' => 'Cancelado'] as $estado => $nombre) {
        Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
            ->fillForm(['estado' => $estado])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(ProyectoResource::getUrl('vista', ['record' => $this->proyecto]))->assertOk()->assertSee($nombre);
        $this->get(ProyectoResource::getUrl('index'))->assertOk()->assertSee($nombre);
    }
});
