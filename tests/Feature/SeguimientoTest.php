<?php

use App\Enums\Estado;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Seguimiento;
use App\Filament\Widgets\TareasPendientes;
use App\Filament\Widgets\UltimosProyectos;
use App\Models\CambioEstado;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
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

    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Biblioteca']);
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
    $ana = ($this->tarea)($this->ana)->id;
    $luis = ($this->tarea)($this->luis)->id;
    $marta = ($this->tarea)($this->marta)->id;
    $terminada = ($this->tarea)($this->ana, ['estado' => 'completado'])->id;

    $this->actingAs($this->jefe)->get(Seguimiento::getUrl())->assertOk()->assertSeeInOrder(['Datos', 'Marta', 'Web', 'Ana', 'Luis']);
    $pagina = Livewire::test(Seguimiento::class);
    expect(tareasDe($pagina))->toBe([$marta, $ana, $luis]);
    expect(tareasDe($pagina->set('grupo', 'Datos')))->toBe([$marta]);
    expect(tareasDe($pagina->set('grupo', '')->set('tareas', 'todas')))->toEqualCanonicalizing([$ana, $luis, $marta, $terminada]);

    // Cada uno se ve el primero.
    $this->actingAs($this->luis)->get(Seguimiento::getUrl())->assertOk()->assertDontSee('Marta');
    expect(tareasDe(Livewire::test(Seguimiento::class)))->toBe([$luis, $ana]);
    expect(tareasDe(Livewire::test(Seguimiento::class)->set('grupo', 'Datos')))->toBe([]);

    $this->luis->update(['grupo_id' => null]);
    $this->actingAs($this->luis->fresh());
    expect(tareasDe(Livewire::test(Seguimiento::class)))->toBe([$luis]);
});

test('el titular dice quién va con retraso y quién está libre', function () {
    $this->actingAs($this->jefe);
    Livewire::test(Seguimiento::class)->assertSee('Todavía no hay tareas')->assertSee(['Ana', 'Sin tareas abiertas']);

    ($this->tarea)($this->luis, ['fecha_fin' => '2026-06-08']);
    Livewire::test(Seguimiento::class)->assertSee(['Ninguna tarea atrasada', 'Hay 1 abierta. Ana y Marta no tienen ninguna.', 'vence el 8 jun']);

    ($this->tarea)($this->luis, ['fecha_fin' => '2026-05-31']);
    ($this->tarea)($this->marta, ['fecha_fin' => '2026-05-20']);
    ($this->tarea)($this->marta, ['fecha_fin' => '2026-05-10', 'estado' => 'cancelado']);
    Livewire::test(Seguimiento::class)
        ->assertSee(['2 tareas atrasadas, de', 'Hay 3 abiertas. Ana no tiene ninguna.', 'venció ayer', 'venció hace 12 días'])
        ->set('quienes', 'atrasos')->assertSee(['Luis', 'Marta'])->assertDontSee('Sin tareas abiertas')
        ->set('quienes', 'libres')->assertSee('Sin tareas abiertas')->assertDontSee('venció');

    $this->actingAs($this->luis);
    Livewire::test(Seguimiento::class)->assertSee('Tienes 1 tarea atrasada')->assertDontSee('Darle una');
});

test('se busca por tarea, por proyecto o por persona, sin mirar las tildes', function () {
    $base = ($this->tarea)($this->ana, ['titulo' => 'Diseñar la base'])->id;
    $pruebas = ($this->tarea)($this->ana, ['titulo' => 'Pruebas'])->id;
    $otra = ($this->tarea)($this->luis, ['titulo' => 'Publicación'])->id;
    $this->actingAs($this->jefe);
    $buscar = fn (string $texto) => tareasDe(Livewire::test(Seguimiento::class)->set('buscar', $texto));

    expect($buscar('PUBLICACION'))->toBe([$otra])
        ->and($buscar('disenar'))->toBe([$base])
        ->and($buscar('ana'))->toBe([$base, $pruebas])
        ->and($buscar('biblioteca'))->toBe([$base, $pruebas, $otra])
        ->and($buscar('zzz'))->toBe([]);
});

test('las tareas que no lleva nadie salen al final, solo para el administrador', function () {
    $suelta = ($this->tarea)($this->ana, ['responsable_id' => null, 'titulo' => 'Suelta', 'fecha_fin' => '2026-05-20'])->id;
    $ana = ($this->tarea)($this->ana)->id;
    $this->actingAs($this->jefe);

    $pagina = Livewire::test(Seguimiento::class)->assertSee(['Sin asignar', '1 tarea atrasada, sin asignar']);
    expect(tareasDe($pagina))->toBe([$ana, $suelta]);

    $this->actingAs($this->ana);
    Livewire::test(Seguimiento::class)->assertDontSee('Suelta');
});

test('desde «Seguimiento» se abre el detalle, pero no el de otro grupo', function () {
    $luis = ($this->tarea)($this->luis, ['descripcion' => '<p>Con sus relaciones</p>']);
    $marta = ($this->tarea)($this->marta);
    $this->actingAs($this->luis);

    Livewire::test(Seguimiento::class)
        ->mountAction('verTarea', ['tarea' => $luis->id])
        ->assertMountedActionModalSee(['Con sus relaciones', 'Ver la hoja de ruta', 'Actualizar'])
        ->assertMountedActionModalDontSee('Borrar');

    Livewire::test(Seguimiento::class)
        ->call('mountAction', 'verTarea', ['tarea' => $marta->id])
        ->assertNotFound();
});

test('a quien está libre se le da una tarea, y entra en el equipo si hace falta', function () {
    $pablo = User::factory()->create(['name' => 'Pablo']);
    $this->actingAs($this->jefe);
    $dar = TestAction::make('darTarea')->arguments(['persona' => $pablo->id]);

    Livewire::test(Seguimiento::class)
        ->callAction($dar, ['titulo' => 'Sin proyecto'])
        ->assertHasFormErrors(['proyecto']);

    Livewire::test(Seguimiento::class)
        ->mountAction($dar)
        ->setActionData(['titulo' => 'Revisar los textos', 'proyecto' => $this->proyecto->id])
        ->assertMountedActionModalSee('Pablo entrará en el equipo de este proyecto.')
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertSee('Revisar los textos');

    expect(RoadmapItem::sole()->responsable_id)->toBe($pablo->id)
        ->and($this->proyecto->participa($pablo))->toBeTrue();

    // Con quien ya está en el equipo no se repite, y se propone su proyecto.
    Livewire::test(Seguimiento::class)
        ->mountAction(TestAction::make('darTarea')->arguments(['persona' => $this->luis->id]))
        ->assertActionDataSet(['proyecto' => $this->proyecto->id])
        ->setActionData(['titulo' => 'Otra'])
        ->callMountedAction()
        ->assertHasNoFormErrors();
    expect($this->proyecto->miembros()->count())->toBe(3);

    $this->actingAs($this->luis);
    Livewire::test(Seguimiento::class)->assertActionHidden(TestAction::make('darTarea')->arguments(['persona' => $this->ana->id]));
});

test('el tiempo por persona solo compara tareas con los dos datos', function () {
    ($this->tarea)($this->ana, ['estado' => 'completado', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-05', 'inicio_real' => '2026-05-01', 'fin_real' => '2026-05-08']);
    ($this->tarea)($this->ana, ['estado' => 'completado', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-20']);
    ($this->tarea)($this->ana, ['estado' => 'en_progreso', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-02']);

    expect($this->ana->tiempos())->toBe(['tareas' => 1, 'previsto' => 5, 'real' => 8]);

    $this->actingAs($this->jefe);
    Livewire::test(Seguimiento::class)->assertSee(['3 días más', 'en 1 terminada', 'Nada terminado']);

    // La comparación entre personas es para el administrador; cada uno ve la suya.
    $this->actingAs($this->luis);
    Livewire::test(Seguimiento::class)->assertSee(['Ana', 'Nada terminado'])->assertDontSee('3 días más');
    $this->actingAs($this->ana);
    Livewire::test(Seguimiento::class)->assertSee('3 días más')->assertDontSee('Nada terminado');
});

test('«Seguimiento» no consulta la base de datos por cada tarea ni por cada persona', function () {
    $this->actingAs($this->jefe);
    $contar = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(Seguimiento::class)->set('tareas', 'todas');

        return count(DB::getQueryLog());
    };
    $datos = ['estado' => 'completado', 'fecha_inicio' => '2026-05-01', 'fecha_fin' => '2026-05-05', 'inicio_real' => '2026-05-01'];
    ($this->tarea)($this->ana, $datos);
    $contar();
    $una = $contar();

    foreach (range(1, 4) as $n) {
        $nueva = User::factory()->create(['grupo_id' => $this->datos->id]);
        ($this->tarea)($nueva, $datos);
        ($this->tarea)($nueva);
    }
    expect($contar())->toBe($una);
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
