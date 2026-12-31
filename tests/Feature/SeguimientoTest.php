<?php

use App\Enums\Estado;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Seguimiento;
use App\Filament\Widgets\TareasPendientes;
use App\Filament\Widgets\TiempoPorPersona;
use App\Filament\Widgets\UltimosProyectos;
use App\Models\CambioEstado;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo('2026-06-01 15:00:00');

    $this->web = Grupo::create(['nombre' => 'Web', 'color' => '#2BC2BC']);
    $this->datos = Grupo::create(['nombre' => 'Datos', 'color' => '#EAB308']);

    $this->ana = User::factory()->create(['name' => 'Ana', 'grupo_id' => $this->web->id]);
    $this->luis = User::factory()->create(['name' => 'Luis', 'grupo_id' => $this->web->id]);
    $this->marta = User::factory()->create(['name' => 'Marta', 'grupo_id' => $this->datos->id]);
    $this->jefe = tap(User::factory()->create(['name' => 'Jefe']))->syncRoles('admin');

    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'tipo' => 'grupal', 'nombre' => 'Biblioteca']);
    $this->proyecto->miembros()->attach([$this->luis->id, $this->marta->id]);

    $this->tarea = fn (User $responsable, array $datos = []) => RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $responsable->id,
        'titulo' => 'Tarea de '.$responsable->name,
        ...$datos,
    ]);
    $this->dia = fn (int $dia) => $this->travelTo("2026-06-{$dia} 15:00:00");
});

test('los días en pausa no cuentan como trabajo', function () {
    $tarea = ($this->tarea)($this->ana, ['estado' => 'en_progreso', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05']);

    ($this->dia)(3);
    $tarea->update(['estado' => 'pausado']);
    expect($tarea->diasReales())->toBe(3);

    ($this->dia)(9);
    expect($tarea->diasReales())->toBe(3);

    ($this->dia)(10);
    $tarea->update(['estado' => 'en_progreso']);
    ($this->dia)(11);
    $tarea->update(['estado' => 'completado']);
    ($this->dia)(25);

    // Del 1 al 3 y del 10 al 11.
    expect($tarea->fresh()->diasReales())->toBe(5)->and($tarea->diasPrevistos())->toBe(5);
});

test('reabrir una tarea no cuenta los días que estuvo terminada', function () {
    $tarea = ($this->tarea)($this->ana, ['estado' => 'en_progreso']);
    ($this->dia)(2);
    $tarea->update(['estado' => 'completado']);
    ($this->dia)(20);
    $tarea->update(['estado' => 'en_progreso', 'progreso' => 80]);
    ($this->dia)(21);

    expect($tarea->diasReales())->toBe(4);
});

test('sin fechas no se inventan días', function () {
    $tarea = ($this->tarea)($this->ana, ['fecha_fin' => '2026-06-05']);
    expect($tarea->diasPrevistos())->toBeNull()->and($tarea->diasReales())->toBeNull();

    $tarea->update(['estado' => 'completado']);
    expect($tarea->diasReales())->toBeNull();

    $corregida = ($this->tarea)($this->ana, ['estado' => 'completado', 'inicio_real' => '2026-05-20', 'fin_real' => '2026-05-22']);
    expect($corregida->diasReales())->toBe(3);
});

test('la actividad guarda quién cambió el estado, solo cuando cambia', function () {
    $this->actingAs($this->ana);
    $tarea = ($this->tarea)($this->luis);
    $tarea->update(['titulo' => 'Otro título']);
    $tarea->update(['estado' => 'en_progreso']);

    expect(CambioEstado::pluck('estado')->all())->toBe([Estado::Pendiente, Estado::EnProgreso])
        ->and(CambioEstado::pluck('user_id')->unique()->all())->toBe([$this->ana->id]);

    expect(view('filament.roadmap.detalle-tarea', ['tarea' => $tarea])->render())->toContain('01/06/2026 · Ana');
});

test('cada quien ve las tareas de su grupo y el administrador todas', function () {
    $ana = ($this->tarea)($this->ana);
    $luis = ($this->tarea)($this->luis);
    $marta = ($this->tarea)($this->marta);
    $terminada = ($this->tarea)($this->ana, ['estado' => 'completado']);

    $this->actingAs($this->jefe)->get(Seguimiento::getUrl())->assertOk()->assertSee('Web')->assertSee('Datos');
    Livewire::test(Seguimiento::class)
        ->assertCanSeeTableRecords([$ana, $luis, $marta])
        ->assertCanNotSeeTableRecords([$terminada])
        ->filterTable('grupo', $this->datos->id)
        ->assertCanSeeTableRecords([$marta])
        ->assertCanNotSeeTableRecords([$ana, $luis])
        ->resetTableFilters()
        ->set('tableGrouping', 'responsable.name:asc')
        ->assertCanSeeTableRecords([$ana, $luis, $marta]);

    $this->actingAs($this->luis)->get(Seguimiento::getUrl())->assertOk();
    Livewire::test(Seguimiento::class)
        ->assertCanSeeTableRecords([$ana, $luis])
        ->assertCanNotSeeTableRecords([$marta]);

    $this->luis->update(['grupo_id' => null]);
    $this->actingAs($this->luis->fresh());
    Livewire::test(Seguimiento::class)
        ->assertCanSeeTableRecords([$luis])
        ->assertCanNotSeeTableRecords([$ana, $marta]);
});

test('se pueden filtrar las tareas atrasadas', function () {
    $atrasada = ($this->tarea)($this->ana, ['fecha_fin' => '2026-05-31']);
    $hoy = ($this->tarea)($this->ana, ['fecha_fin' => '2026-06-01']);
    $cancelada = ($this->tarea)($this->ana, ['fecha_fin' => '2026-05-31', 'estado' => 'cancelado']);
    $this->actingAs($this->jefe);

    Livewire::test(Seguimiento::class)
        ->filterTable('atrasadas')
        ->assertCanSeeTableRecords([$atrasada])
        ->assertCanNotSeeTableRecords([$hoy, $cancelada]);

    expect($atrasada->estaAtrasada())->toBeTrue()->and($hoy->estaAtrasada())->toBeFalse()->and($cancelada->estaAtrasada())->toBeFalse();
});

test('el tiempo por persona solo compara tareas con los dos datos', function () {
    ($this->tarea)($this->ana, ['estado' => 'completado', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-05', 'inicio_real' => '2026-05-01', 'fin_real' => '2026-05-08']);
    ($this->tarea)($this->ana, ['estado' => 'completado', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-20']);
    ($this->tarea)($this->ana, ['estado' => 'en_progreso', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-02']);

    expect($this->ana->tiempos())->toBe(['tareas' => 1, 'previsto' => 5, 'real' => 8]);

    $this->actingAs($this->jefe);
    Livewire::test(TiempoPorPersona::class)
        ->assertCanSeeTableRecords([$this->ana, $this->luis, $this->marta])
        ->assertCanNotSeeTableRecords([$this->jefe])
        ->assertTableColumnStateSet('diferencia', '3 d más', $this->ana)
        ->assertTableColumnStateSet('atrasadas', 1, $this->ana)
        ->assertTableColumnStateSet('diferencia', null, $this->luis);

    $this->actingAs($this->luis);
    Livewire::test(TiempoPorPersona::class)
        ->assertCanSeeTableRecords([$this->luis])
        ->assertCanNotSeeTableRecords([$this->ana, $this->marta]);
});

test('el inicio del administrador muestra los últimos proyectos y las tareas pendientes', function () {
    foreach (range(1, 6) as $i) {
        $this->travel(1)->minutes();
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Proyecto $i"]);
    }
    $sinFecha = ($this->tarea)($this->ana);
    $tarde = ($this->tarea)($this->ana, ['fecha_fin' => '2026-06-20']);
    $pronto = ($this->tarea)($this->luis, ['fecha_fin' => '2026-06-02']);
    $terminada = ($this->tarea)($this->luis, ['estado' => 'completado']);

    $this->actingAs($this->jefe)->get(Dashboard::getUrl())->assertOk();
    Livewire::test(UltimosProyectos::class)
        ->assertCanSeeTableRecords(Proyecto::latest()->take(5)->get(), inOrder: true)
        ->assertCanNotSeeTableRecords([$this->proyecto]);
    Livewire::test(TareasPendientes::class)
        ->assertCanSeeTableRecords([$pronto, $tarde, $sinFecha], inOrder: true)
        ->assertCanNotSeeTableRecords([$terminada]);

    $this->actingAs($this->ana);
    expect(UltimosProyectos::canView())->toBeFalse()->and(TareasPendientes::canView())->toBeFalse();
    $this->get(Dashboard::getUrl())->assertOk()->assertSee('Nueva tarea');
});

test('el botón rápido crea la tarea en un proyecto propio', function () {
    $this->actingAs($this->luis);

    Livewire::test(Dashboard::class)
        ->mountAction('nuevaTarea')
        ->assertActionDataSet(['proyecto' => $this->proyecto->id, 'responsable_id' => $this->luis->id])
        ->setActionData(['titulo' => 'Rápida', 'responsable_id' => $this->marta->id, 'fecha_fin' => '2026-06-09'])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertNotified('Tarea creada');

    $tarea = RoadmapItem::sole();
    expect($tarea->titulo)->toBe('Rápida')
        ->and($tarea->proyecto_id)->toBe($this->proyecto->id)
        ->and($tarea->responsable_id)->toBe($this->marta->id)
        ->and($tarea->fecha_fin->toDateString())->toBe('2026-06-09');
});

test('el botón rápido crea también el proyecto si hace falta', function () {
    $nueva = User::factory()->create();
    $this->actingAs($nueva);

    Livewire::test(Dashboard::class)
        ->mountAction('nuevaTarea')
        ->assertActionDataSet(['proyecto' => 'nuevo'])
        ->setActionData(['titulo' => 'Primera'])
        ->callMountedAction()
        ->assertHasFormErrors(['nombre_proyecto'])
        ->setActionData(['nombre_proyecto' => 'Mi proyecto'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $proyecto = $nueva->proyectos()->sole();
    expect($proyecto->nombre)->toBe('Mi proyecto')
        ->and($proyecto->roadmapItems()->sole()->responsable_id)->toBe($nueva->id);
});

test('el botón rápido no escribe en proyectos ajenos ni asigna a gente de fuera', function () {
    $ajeno = Proyecto::create(['user_id' => $this->marta->id, 'nombre' => 'Ajeno']);
    $this->actingAs($this->luis);

    Livewire::test(Dashboard::class)
        ->callAction('nuevaTarea', ['titulo' => 'Colada', 'proyecto' => $ajeno->id])
        ->assertHasFormErrors(['proyecto']);
    Livewire::test(Dashboard::class)
        ->callAction('nuevaTarea', ['titulo' => 'Colada', 'proyecto' => $this->proyecto->id, 'responsable_id' => $this->jefe->id])
        ->assertHasFormErrors(['responsable_id']);

    expect(RoadmapItem::count())->toBe(0);
});
