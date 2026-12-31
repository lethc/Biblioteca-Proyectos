<?php

use App\Enums\Estado;
use App\Filament\Actions\ActualizarTareaAction;
use App\Filament\Actions\CompletarTareaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Filament\Widgets\MisTareas;
use App\Filament\Widgets\TareasPendientes;
use App\Livewire\ChecklistManager;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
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

test('al pulsar una tarea se abre su detalle en la misma página', function (string $lista, array $datos, bool $admin) {
    $this->actingAs($admin ? $this->jefe : $this->ana);

    $pagina = Livewire::test($lista, $datos ? ['record' => $this->proyecto->id] : []);
    expect($pagina->instance()->getTable()->getRecordAction($this->tarea))->toBe('view')
        ->and($pagina->instance()->getTable()->getRecordUrl($this->tarea))->toBeNull();

    $pagina->mountAction(TestAction::make('view')->table($this->tarea))
        ->assertMountedActionModalSee(['Diseñar la base', 'Biblioteca', 'Con sus relaciones', 'Subtareas'])
        ->{$lista === RoadmapProyecto::class ? 'assertMountedActionModalDontSee' : 'assertMountedActionModalSee'}('Ver la hoja de ruta');
})->with([
    [MisTareas::class, [], false],
    [TareasPendientes::class, [], true],
    [Seguimiento::class, [], false],
    [RoadmapProyecto::class, ['record'], false],
]);

test('la ventana del detalle no es un formulario, porque dentro va el de las subtareas', function () {
    $pagina = Livewire::test(MisTareas::class)
        ->mountAction(TestAction::make(VerTareaAction::class)->table($this->tarea))
        ->instance();

    // Un formulario dentro de otro deja los botones del pie fuera de la ventana.
    expect($pagina->getMountedAction()->hasFormWrapper())->toBeFalse();
});

test('desde el detalle se actualiza y se completa la tarea', function () {
    $detalle = TestAction::make(VerTareaAction::class)->table($this->tarea);

    Livewire::test(MisTareas::class)
        ->callAction([$detalle, ActualizarTareaAction::class], ['estado' => 'en_progreso', 'progreso' => 30])
        ->assertHasNoErrors()
        ->assertMountedActionModalSee('30%');
    expect($this->tarea->refresh()->progreso)->toBe(30);

    Livewire::test(MisTareas::class)->callAction([$detalle, CompletarTareaAction::class]);
    expect($this->tarea->refresh()->estado)->toBe(Estado::Completado);
});

test('quien no participa mira la tarea pero no la cambia', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id])
        ->mountAction(TestAction::make(VerTareaAction::class)->table($this->tarea))
        ->assertMountedActionModalSee('Diseñar la base')
        ->assertMountedActionModalDontSee(['Actualizar', 'Completar']);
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
    $abrir = fn () => Livewire::test(MisTareas::class)
        ->mountAction(TestAction::make(ActualizarTareaAction::class)->table($this->tarea));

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

    Livewire::test(MisTareas::class)
        ->mountAction(TestAction::make(CompletarTareaAction::class)->table($this->tarea))
        ->assertMountedActionModalSee('Quedan 2 subtareas sin marcar.');
});
