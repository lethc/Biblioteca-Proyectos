<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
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
        ->and(collect($pagina->mountedActions)->last()['hasUnsavedChangesAlert'])->toBeTrue();
});

test('una ventana sin nada que escribir se cierra como siempre', function (array $acciones) {
    $pagina = Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->mountAction([TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]), ...$acciones])
        ->instance();
    $accion = $pagina->getMountedAction();

    expect($accion->isModalClosedByClickingAway())->toBeTrue()
        ->and($accion->isModalClosedByEscaping())->toBeTrue()
        ->and(collect($pagina->mountedActions)->last()['hasUnsavedChangesAlert'])->toBeFalse();
})->with(['el detalle' => [[]], 'borrar' => [[DeleteAction::class]]]);

test('las páginas para editar avisan al salir con cambios', function () {
    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->assertSeeHtml('setUpFilamentUnsavedDataChangesAlert');

    $perfil = Livewire::test(MiPerfil::class)->assertSeeHtml('setUpFilamentUnsavedDataChangesAlert');
    $perfil->call('editar', 'contacto')->fillForm(['telefono' => '+51987654321']);

    // Con algo escrito no se cambia de apartado; al cancelar o guardar, sí.
    $perfil->call('editar', 'bio')->assertNotified('Tienes cambios sin guardar')->assertSet('editando', 'contacto')->assertSet('data.telefono', '+51987654321');
    $perfil->call('cancelar')->call('editar', 'bio')->assertSet('editando', 'bio');
    expect($this->ana->refresh()->telefono)->toBeNull();

    $perfil->call('editar', 'contacto')->assertSet('editando', 'contacto');
    $antes = $perfil->get('savedDataHash');
    $perfil->fillForm(['telefono' => '+51987654321'])->call('save')->assertHasNoFormErrors()->assertSet('editando', null);
    expect($perfil->get('savedDataHash'))->not->toBe($antes)
        ->and($this->ana->refresh()->telefono)->toBe('+51987654321');
});
