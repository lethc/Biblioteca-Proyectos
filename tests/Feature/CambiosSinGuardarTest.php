<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create();
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Biblioteca']);
    $this->tarea = RoadmapItem::create(['proyecto_id' => $this->proyecto->id, 'titulo' => 'Diseño']);
    $this->actingAs($this->ana);
});

test('una ventana con formulario no se cierra por accidente', function () {
    $pagina = Livewire::test(Dashboard::class)->mountAction('nuevaTarea')->instance();
    $accion = $pagina->getMountedAction();

    expect($accion->isModalClosedByClickingAway())->toBeFalse()
        ->and($accion->isModalClosedByEscaping())->toBeFalse()
        ->and($pagina->mountedActions[0]['hasUnsavedChangesAlert'])->toBeTrue();
});

test('una ventana sin nada que escribir se cierra como siempre', function (string $clase) {
    $pagina = Livewire::test(RoadmapProyecto::class, ['record' => $this->proyecto->id])
        ->mountAction(TestAction::make($clase)->table($this->tarea))
        ->instance();
    $accion = $pagina->getMountedAction();

    expect($accion->isModalClosedByClickingAway())->toBeTrue()
        ->and($accion->isModalClosedByEscaping())->toBeTrue()
        ->and($pagina->mountedActions[0]['hasUnsavedChangesAlert'])->toBeFalse();
})->with([[ViewAction::class], [DeleteAction::class]]);

test('las páginas para editar avisan al salir con cambios', function () {
    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->assertSeeHtml('setUpFilamentUnsavedDataChangesAlert');

    $perfil = Livewire::test(MiPerfil::class)->assertSeeHtml('setUpFilamentUnsavedDataChangesAlert');
    $antes = $perfil->get('savedDataHash');

    $perfil->fillForm(['telefono' => '+51987654321'])->call('save')->assertHasNoFormErrors();
    expect($perfil->get('savedDataHash'))->not->toBe($antes);
});
