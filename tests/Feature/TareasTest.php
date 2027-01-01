<?php

use App\Enums\Estado;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\DeleteAction;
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
    $pagina = fn () => Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id]);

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

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->callAction([TestAction::make('verTarea')->arguments(['tarea' => $tarea->id]), EditAction::class], ['titulo' => 'Nuevo'])
        ->assertHasNoErrors()
        ->unmountAction()
        ->callAction([TestAction::make('verTarea')->arguments(['tarea' => $tarea->id]), EditAction::class], ['responsable_id' => $this->responsable->id])
        ->assertHasNoErrors();

    expect($tarea->refresh()->titulo)->toBe('Nuevo')
        ->and($tarea->responsable_id)->toBe($this->responsable->id);
});

test('las fechas reales se corrigen a mano, sin fechas futuras ni al revés', function () {
    $tarea = ($this->tarea)(['estado' => 'en_progreso']);
    $this->actingAs($this->responsable);
    $editar = fn (array $datos) => Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->callAction([TestAction::make('verTarea')->arguments(['tarea' => $tarea->id]), EditAction::class], $datos);

    $editar(['estado' => 'completado', 'inicio_real' => '2026-06-01', 'fin_real' => '2026-06-05'])->assertHasNoErrors();
    expect($tarea->refresh()->inicio_real->toDateString())->toBe('2026-06-01')
        ->and($tarea->fin_real->toDateString())->toBe('2026-06-05');

    $editar(['fin_real' => '2026-05-20'])->assertHasFormErrors(['fin_real']);
    $editar(['fin_real' => '2026-07-20'])->assertHasFormErrors(['fin_real']);
    $editar(['fecha_inicio' => '2026-06-10', 'fecha_fin' => '2026-06-01'])->assertHasFormErrors(['fecha_fin']);
});

test('un practicante lleva sus tareas desde el inicio', function () {
    $tarea = ($this->tarea)();
    $this->actingAs($this->miembro);

    Livewire::test(Dashboard::class)
        ->assertSee($tarea->titulo)
        ->callAction(TestAction::make('actualizar')->arguments(['tarea' => $tarea->id]), ['estado' => 'pausado', 'progreso' => 50, 'inicio_real' => '2026-06-02'])
        ->assertHasNoFormErrors();
    expect($tarea->refresh()->estado)->toBe(Estado::Pausado)->and($tarea->progreso)->toBe(50);

    Livewire::test(Dashboard::class)
        ->callAction(TestAction::make('completar')->arguments(['tarea' => $tarea->id]))
        ->assertHasNoFormErrors();
    expect($tarea->refresh()->estado)->toBe(Estado::Completado)
        ->and($tarea->inicio_real->toDateString())->toBe('2026-06-02')
        ->and($tarea->fin_real->toDateString())->toBe('2026-06-10');
});

test('al completar una tarea sin empezar se pregunta cuándo se empezó', function () {
    $tarea = ($this->tarea)();
    $this->actingAs($this->miembro);

    Livewire::test(Dashboard::class)
        ->callAction(TestAction::make('completar')->arguments(['tarea' => $tarea->id]), ['inicio_real' => '2026-06-08'])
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

test('las pantallas de tareas y del Gantt llevan a la hoja de ruta', function (string $pantalla) {
    $this->actingAs($this->otro)
        ->get("/admin/proyectos/{$this->proyecto->id}/{$pantalla}")
        ->assertRedirect(ProyectoResource::hojaDeRuta($this->proyecto));
})->with(['roadmap', 'gantt']);

test('el Gantt externo se abre desde la hoja de ruta, con tareas o sin ellas', function () {
    $this->proyecto->update(['gantt_url' => 'https://ejemplo.test/gantt']);
    $this->actingAs($this->otro);
    $hoja = fn () => $this->get(ProyectoResource::hojaDeRuta($this->proyecto))->assertOk();

    $hoja()->assertSee('https://ejemplo.test/gantt')->assertDontSee('Crear la primera tarea');
    ($this->tarea)();
    $hoja()->assertSee('https://ejemplo.test/gantt')->assertDontSee('Nueva tarea');

    $this->actingAs($this->responsable);
    $hoja()->assertSee('Nueva tarea');
    RoadmapItem::query()->delete();
    $hoja()->assertSee('Crear la primera tarea');
});

test('la hoja de ruta se filtra y se busca sin mover el calendario', function () {
    ($this->tarea)(['titulo' => 'Diseñar la base', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05']);
    ($this->tarea)(['titulo' => 'Publicación', 'responsable_id' => $this->responsable->id, 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-08-20']);
    ($this->tarea)(['titulo' => 'Hablar con el cliente', 'estado' => 'completado']);
    $this->actingAs($this->responsable);

    $hoja = Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->set('tab', 'roadmap');
    $filtros = preg_replace('/\s+/', ' ', strip_tags($hoja->html()));
    expect($filtros)->toContain('Todas 3', 'Abiertas 2', 'Atrasadas 1', 'Mías 1');

    $hoja->set('filtroTareas', 'atrasadas')->assertSee('Diseñar la base')->assertDontSee('Publicación')->assertSee('ago')
        ->set('filtroTareas', 'mias')->assertSee('Publicación')->assertDontSee('Diseñar la base')
        ->set('filtroTareas', 'abiertas')->assertSee(['Diseñar la base', 'Publicación'])->assertDontSee('Hablar con el cliente')
        ->set('filtroTareas', 'todas')
        ->set('buscarTarea', 'PUBLICACION')->assertSee('Publicación')->assertDontSee('Diseñar la base')
        ->set('buscarTarea', 'luis')->assertSee(['Diseñar la base', 'Hablar con el cliente'])->assertDontSee('Publicación')
        ->set('buscarTarea', 'nada de esto')->assertSee('Ninguna tarea coincide')
        ->call('quitarFiltros')->assertSee(['Diseñar la base', 'Publicación', 'Hablar con el cliente']);

    // Al cambiar de pestaña los filtros se olvidan.
    $hoja->set('filtroTareas', 'mias')->set('tab', 'resumen')->assertSet('filtroTareas', 'todas');

    // Lo que no exista en la dirección enseña todas.
    $this->get(ProyectoResource::hojaDeRuta($this->proyecto).'&tareas=otra')->assertOk()->assertSee('Publicación');
});

test('al crear una tarea se quitan los filtros, para que se vea', function () {
    ($this->tarea)();
    $this->actingAs($this->responsable);

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->set('tab', 'roadmap')
        ->set('buscarTarea', 'base')
        ->callAction('crearTarea', ['titulo' => 'Revisar los textos'])
        ->assertHasNoFormErrors()
        ->assertSet('buscarTarea', '')
        ->assertSee('Revisar los textos');
});

test('una tarea se actualiza, se completa y se borra desde la hoja de ruta', function () {
    $tarea = ($this->tarea)(['titulo' => 'Preparar la entrega']);
    $this->actingAs($this->miembro);
    $detalle = TestAction::make('verTarea')->arguments(['tarea' => $tarea->id]);
    $hoja = Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->set('tab', 'roadmap');

    $hoja->callAction([$detalle, 'actualizar'], ['estado' => 'en_progreso', 'progreso' => 30])->assertHasNoErrors();
    expect($tarea->refresh()->progreso)->toBe(30);

    $hoja->unmountAction()->callAction([$detalle, 'completar']);
    expect($tarea->refresh()->estado)->toBe(Estado::Completado);

    $hoja->unmountAction()->callAction([$detalle, DeleteAction::class])
        ->assertActionNotMounted()
        ->assertNoRedirect()
        ->assertSee('Este proyecto todavía no tiene tareas');
    expect(RoadmapItem::find($tarea->id))->toBeNull();
});

test('desde un proyecto no se abren las tareas de otro', function () {
    $ajeno = Proyecto::create(['user_id' => $this->otro->id, 'nombre' => 'Agenda']);
    $tarea = ($this->tarea)(['proyecto_id' => $ajeno->id]);
    $this->actingAs($this->responsable);

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->call('mountAction', 'verTarea', ['tarea' => $tarea->id])
        ->assertNotFound();
});

test('un proyecto también se puede pausar o cancelar', function () {
    $this->actingAs($this->responsable);

    foreach (['pausado' => ['Pausado', 'En pausa'], 'cancelado' => ['Cancelado', 'Cancelado']] as $estado => [$nombre, $enLista]) {
        Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
            ->fillForm(['estado' => $estado])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(ProyectoResource::getUrl('vista', ['record' => $this->proyecto]))->assertOk()->assertSee($nombre);
        $this->get(ProyectoResource::getUrl('index'))->assertOk()->assertSee($enLista);
    }
});
