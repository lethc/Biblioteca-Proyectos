<?php

use App\Enums\Estado;
use App\Filament\Actions\ActualizarTareaAction;
use App\Filament\Actions\CompletarTareaAction;
use App\Filament\Actions\DescribirTareaAction;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Livewire\ChecklistManager;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Support\ResumenDeTarea;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->jefe = User::factory()->create()->syncRoles('admin');
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Biblioteca']);
    $this->tarea = RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $this->ana->id,
        'titulo' => 'Diseñar la base',
        'descripcion' => '<p>Con sus relaciones</p>',
    ])->refresh();
    $this->subtareas = fn (bool ...$hechas) => collect($hechas)->map(fn (bool $hecha, int $i) => $this->tarea
        ->checklistItems()->create(['titulo' => "Paso $i", 'completado' => $hecha, 'orden' => $i]));
    $this->actingAs($this->ana);
});

test('al pulsar una tarea se abre su detalle en la misma página', function (bool $admin) {
    $this->tarea->update(['fecha_fin' => RoadmapItem::hoy()]);
    $this->travel(3)->days();
    $this->actingAs($admin ? $this->jefe : $this->ana);

    $pagina = Livewire::test(Dashboard::class);
    expect(tareasDe($pagina))->toBe([$this->tarea->id]);

    $pagina->mountAction(TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]))
        ->assertMountedActionModalSee(['Diseñar la base', 'Biblioteca', 'Con sus relaciones', 'Subtareas'])
        ->assertMountedActionModalSee('<a href="'.ProyectoResource::hojaDeRuta($this->proyecto->id).'"', escape: false)
        // Los datos de la tarea se cambian desde su proyecto.
        ->assertMountedActionModalDontSee(['Editar', 'Borrar']);
})->with([false, true]);

test('la ventana del detalle no es un formulario, porque dentro va el de las subtareas', function () {
    $pagina = Livewire::test(Dashboard::class)
        ->mountAction(TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]))
        ->instance();

    // Un formulario dentro de otro deja los botones del pie fuera de la ventana.
    expect($pagina->getMountedAction()->hasFormWrapper())->toBeFalse();
});

test('desde el detalle se actualiza y se completa la tarea', function () {
    $detalle = TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]);

    Livewire::test(Dashboard::class)
        ->callAction([$detalle, ActualizarTareaAction::class], ['estado' => 'en_progreso', 'progreso' => 30])
        ->assertHasNoErrors()
        ->assertMountedActionModalSee('30 % hecho');
    expect($this->tarea->refresh()->progreso)->toBe(30);

    Livewire::test(Dashboard::class)->callAction([$detalle, CompletarTareaAction::class]);
    expect($this->tarea->refresh()->estado)->toBe(Estado::Completado);
});

test('quien no participa mira la tarea pero no la cambia', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->mountAction(TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]))
        ->assertMountedActionModalSee('Diseñar la base')
        ->assertMountedActionModalDontSee(['Actualizar', 'Completar', 'Editar', 'Borrar']);
});

test('el progreso sale de las subtareas y con la última la tarea se completa', function () {
    [$uno, $dos, $tres] = ($this->subtareas)(false, false, false);
    $lista = Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea]);

    $lista->call('toggleChecklist', $uno->id)->assertNotified('La tarea está en progreso')->assertSee('1 de 3 hechas');
    expect($this->tarea->refresh()->progreso)->toBe(33)
        ->and($this->tarea->estado)->toBe(Estado::EnProgreso)
        ->and($this->tarea->inicio_real)->not->toBeNull();

    $lista->call('toggleChecklist', $dos->id)->call('toggleChecklist', $tres->id)->assertNotified('Tarea completada');
    expect($this->tarea->refresh()->progreso)->toBe(100)->and($this->tarea->estado)->toBe(Estado::Completado);

    // Si se marcó por error, se puede volver atrás.
    $lista->call('toggleChecklist', $tres->id);
    expect($this->tarea->refresh()->progreso)->toBe(66)
        ->and($this->tarea->estado)->toBe(Estado::EnProgreso)
        ->and($this->tarea->fin_real)->toBeNull();
});

test('una tarea terminada no se reabre por marcar lo que quedaba', function () {
    [$uno] = ($this->subtareas)(false, false);
    $this->tarea->update(['estado' => 'completado']);
    $lista = Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea]);

    $lista->call('toggleChecklist', $uno->id);
    expect($this->tarea->refresh()->estado)->toBe(Estado::Completado)->and($this->tarea->progreso)->toBe(100);

    $lista->set('titulo', 'Otro paso')->call('crearSubtarea');
    expect($this->tarea->refresh()->estado)->toBe(Estado::EnProgreso)->and($this->tarea->progreso)->toBe(33);
});

test('con subtareas el progreso no se escribe a mano', function () {
    $this->tarea->update(['estado' => 'en_progreso', 'progreso' => 70]);
    $abrir = fn () => Livewire::test(Dashboard::class)
        ->mountAction(TestAction::make('actualizar')->arguments(['tarea' => $this->tarea->id]));

    $abrir()->assertFormFieldVisible('progreso');

    ($this->subtareas)(true, false);
    $abrir()->assertFormFieldHidden('progreso')
        ->assertMountedActionModalSee('El progreso se calcula con las subtareas.')
        ->setActionData(['estado' => 'pausado'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($this->tarea->refresh()->progreso)->toBe(50)->and($this->tarea->estado)->toBe(Estado::Pausado);
});

test('al completar se avisa de las subtareas sin marcar', function () {
    ($this->subtareas)(true, false, false);

    Livewire::test(Dashboard::class)
        ->mountAction(TestAction::make('completar')->arguments(['tarea' => $this->tarea->id]))
        ->assertMountedActionModalSee('Quedan 2 subtareas sin marcar.');
});

test('el detalle empieza diciendo cómo va la tarea', function (array $datos, string $titular, ?string $fechas) {
    $this->travelTo('2026-06-10 12:00');
    $this->tarea->update($datos);
    $resumen = new ResumenDeTarea($this->tarea->refresh());

    expect(str_replace("\u{A0}", ' ', $resumen->titular()))->toBe($titular)->and($resumen->fechas())->toBe($fechas);
})->with([
    'atrasada' => [['estado' => 'en_progreso', 'progreso' => 70, 'fecha_fin' => '2026-06-04'],
        '70 % hecho, con 6 días de retraso', 'Se entregaba el 4 de junio.'],
    'venció ayer' => [['estado' => 'pausado', 'progreso' => 40, 'fecha_fin' => '2026-06-09'],
        '40 % hecho, con 1 día de retraso', 'Se entregaba el 9 de junio.'],
    'para hoy' => [['estado' => 'en_progreso', 'progreso' => 10, 'fecha_fin' => '2026-06-10'],
        '10 % hecho', 'Se entrega hoy.'],
    'con tiempo' => [['fecha_fin' => '2026-06-20'], 'Sin empezar', 'Se entrega el 20 de junio, dentro de 10 días.'],
    'sin fecha' => [[], 'Sin empezar', 'Sin fecha de entrega.'],
    'terminada tarde' => [
        ['estado' => 'completado', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05', 'inicio_real' => '2026-06-01', 'fin_real' => '2026-06-08'],
        'Hecha en 8 días, 3 más de lo previsto', 'Se terminó el 8 de junio. Se entregaba el 5 de junio.',
    ],
    'terminada antes' => [
        ['estado' => 'completado', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05', 'inicio_real' => '2026-06-02', 'fin_real' => '2026-06-02'],
        'Hecha en 1 día, 4 menos de lo previsto', 'Se terminó el 2 de junio. Se entregaba el 5 de junio.',
    ],
    'terminada sin saber cuándo se empezó' => [['estado' => 'completado'], 'Tarea completada', 'Se terminó el 10 de junio.'],
    'cancelada' => [['estado' => 'cancelado'], 'Tarea cancelada', null],
]);

test('la actividad cuenta qué hizo cada quien, lo último primero', function () {
    foreach (['en_progreso', 'pausado', 'en_progreso', 'completado', 'en_progreso', 'pendiente'] as $estado) {
        $this->tarea->update(['estado' => $estado]);
    }
    auth()->logout();
    $this->tarea->update(['estado' => 'cancelado']);

    expect((new ResumenDeTarea($this->tarea))->actividad()->pluck('frase')->all())->toBe([
        'Se canceló', 'Ana la dejó pendiente', 'Ana la reabrió', 'Ana la completó',
        'Ana la retomó', 'Ana la pausó', 'Ana la puso en marcha', 'Se creó',
    ]);
});

test('los días que estuvo parada se dicen, para que la cuenta cuadre', function () {
    foreach (['2026-06-01' => 'en_progreso', '2026-06-03' => 'pausado', '2026-06-08' => 'en_progreso', '2026-06-10' => 'completado'] as $dia => $estado) {
        $this->travelTo("{$dia} 12:00");
        $this->tarea->update(['estado' => $estado]);
    }
    $resumen = new ResumenDeTarea($this->tarea);

    expect($resumen->titular())->toBe('Hecha en 6 días')
        ->and($resumen->fechas())->toBe('Se terminó el 10 de junio. Estuvo 4 días parada.');
});

test('las subtareas por hacer van primero', function () {
    ($this->subtareas)(true, false, true, false);

    Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea])
        ->assertSeeInOrder($orden = ['Hecha: Paso 1', 'Hecha: Paso 3', 'Hecha: Paso 0', 'Hecha: Paso 2'])
        ->call('editarSubtarea', $this->tarea->checklistItems()->value('id'))
        ->assertSeeInOrder($orden);
});

test('las barras de una tarea usan solo sus fechas', function () {
    $this->travelTo('2026-06-10 12:00');
    $this->proyecto->update(['fecha_fin' => '2026-12-31']);
    $this->tarea->update(['estado' => 'en_progreso', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05', 'inicio_real' => '2026-06-01']);

    $this->blade('@include("filament.roadmap.detalle-tarea")', ['tarea' => $this->tarea->refresh()])
        ->assertSeeInOrder(['del 1 jun al 5 jun', '5 días', 'width: 50%', 'desde el 1 jun', '10 días', 'width: 100%'], false);
});

test('la descripción se escribe desde el detalle, y solo quien puede cambiar la tarea', function () {
    $this->tarea->update(['descripcion' => '<p></p>']);
    $detalle = TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]);

    Livewire::test(Dashboard::class)
        ->mountAction($detalle)
        ->assertMountedActionModalSee('Añadir una descripción');

    Livewire::test(Dashboard::class)
        ->callAction([$detalle, DescribirTareaAction::class], ['descripcion' => '<p>Con sus claves</p>'])
        ->assertHasNoErrors()
        ->assertMountedActionModalSee('Con sus claves')
        ->assertMountedActionModalDontSee('Añadir una descripción');
    expect($this->tarea->refresh()->descripcion)->toBe('<p>Con sus claves</p>');

    $this->actingAs(User::factory()->create());
    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->assertActionVisible($detalle)
        ->assertActionHidden([$detalle, DescribirTareaAction::class])
        ->mountAction($detalle)
        ->assertMountedActionModalSee('Con sus claves')
        ->assertMountedActionModalDontSee('Cambiar');
});

test('el nombre de una subtarea demasiado corto se avisa y no se guarda', function () {
    [$paso] = ($this->subtareas)(false);

    Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea])
        ->call('editarSubtarea', $paso->id)
        ->set('tituloEditando', 'x')
        ->call('guardarEdicion')
        ->assertHasErrors('tituloEditando')
        ->assertSee('El campo nombre debe tener al menos 3 caracteres.');
    expect($paso->refresh()->titulo)->toBe('Paso 0');
});
