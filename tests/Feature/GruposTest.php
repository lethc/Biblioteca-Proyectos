<?php

use App\Enums\Estado;
use App\Filament\Resources\Grupos\GrupoResource;
use App\Filament\Resources\Grupos\Pages\CreateGrupo;
use App\Filament\Resources\Grupos\Pages\EditGrupo;
use App\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\NotificationMailbox;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->web = Grupo::create(['nombre' => 'Web', 'descripcion' => 'Páginas y paneles', 'color' => '#0ea5e9']);
    $this->movil = Grupo::create(['nombre' => 'Móvil', 'color' => '#a855f7']);
    $this->ana = User::factory()->create(['name' => 'Ana', 'grupo_id' => $this->web->id]);
    $this->luis = User::factory()->create(['name' => 'Luis', 'grupo_id' => $this->movil->id]);
    $this->pablo = User::factory()->create(['name' => 'Pablo']);
    $this->pendiente = User::factory()->pendiente()->create(['name' => 'Pendiente']);
    $this->jefe = User::factory()->create(['name' => 'Jefe'])->syncRoles('admin');
    $this->actingAs($this->jefe);
});

test('cada grupo enseña su gente, sus proyectos abiertos y quién no tiene grupo', function () {
    $agenda = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda', 'estado' => Estado::EnProgreso, 'fecha_fin' => RoadmapItem::hoy()]);
    // Es de los dos grupos: participa alguien de cada uno.
    $agenda->miembros()->attach($this->luis);
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Parado', 'estado' => Estado::Pausado])
        ->roadmapItems()->create(['titulo' => 'Tarde', 'estado' => Estado::EnProgreso, 'fecha_fin' => now()->subWeek()]);
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Terminado', 'estado' => Estado::Completado]);

    Livewire::test(ListGrupos::class)
        ->assertSeeInOrder(['Móvil', 'Luis', 'Agenda', 'Web', 'Páginas y paneles', 'Ana', 'Agenda', 'Entrega hoy', 'Parado', 'En pausa. ', '1 tarea atrasada', 'Sin grupo', 'Pablo'])
        ->assertDontSee(['Terminado', 'Pendiente', 'Todavía no hay grupos']);

    Grupo::query()->delete();
    Livewire::test(ListGrupos::class)->assertSee('Todavía no hay grupos');
});

test('se mueve a una persona sin salir de la lista', function () {
    Livewire::test(ListGrupos::class)
        ->call('mover', $this->pablo->id, $this->web->id)->assertNotified('Pablo está ahora en Web')->assertDontSee('Sin grupo')
        ->call('mover', $this->ana->id, $this->movil->id)
        ->call('mover', $this->luis->id)->assertNotified('Luis se ha quedado sin grupo')->assertSee('Sin grupo');

    expect($this->pablo->refresh()->grupo_id)->toBe($this->web->id)
        ->and($this->ana->refresh()->grupo_id)->toBe($this->movil->id)
        ->and($this->luis->refresh()->grupo_id)->toBeNull();
});

test('no se mueve a quien no tiene acceso ni a un grupo que no existe', function () {
    foreach ([[$this->pendiente->id, $this->web->id], [$this->jefe->id, $this->web->id], [$this->pablo->id, 999]] as $datos) {
        Livewire::test(ListGrupos::class)->call('mover', ...$datos)->assertNotFound();
    }
    expect(User::whereNotNull('grupo_id')->count())->toBe(2);

    $this->actingAs($this->ana);
    Livewire::test(ListGrupos::class)->assertForbidden();
});

test('se añade a varias personas a la vez', function () {
    $anadir = TestAction::make('anadir')->arguments(['grupo' => $this->web->id]);

    Livewire::test(ListGrupos::class)->callAction($anadir, ['personas' => [$this->pendiente->id]])->assertHasFormErrors();
    // Quien ya está en el grupo no sale en la lista.
    Livewire::test(ListGrupos::class)->callAction($anadir, ['personas' => [$this->ana->id]])->assertHasFormErrors();
    Livewire::test(ListGrupos::class)->callAction($anadir, ['personas' => [$this->pablo->id, $this->luis->id]])->assertHasNoFormErrors();

    expect($this->web->usuarios()->orderBy('name')->pluck('name')->all())->toBe(['Ana', 'Luis', 'Pablo']);
});

test('un grupo nuevo estrena color y vuelve a la lista', function () {
    Livewire::test(CreateGrupo::class)
        ->assertSchemaStateSet(['color' => '#f59e0b'])
        ->fillForm(['nombre' => 'Datos', 'color' => 'red; position: fixed'])->call('create')->assertHasFormErrors(['color'])
        ->fillForm(['color' => '#22c55e'])->call('create')->assertHasNoFormErrors()
        ->assertRedirect(GrupoResource::getUrl('index'));

    expect(Grupo::firstWhere('nombre', 'Datos')->color)->toBe('#22c55e');
});

test('al borrar un grupo se dice quién se queda sin él', function () {
    expect($this->web->avisoAlEliminar())->toStartWith('Ana se quedará sin grupo.');
    $this->pablo->update(['grupo_id' => $this->web->id]);

    Livewire::test(EditGrupo::class, ['record' => $this->web->id])
        ->mountAction(DeleteAction::class)->assertMountedActionModalSee('Ana y Pablo se quedarán sin grupo.')
        ->callMountedAction();

    expect(Grupo::find($this->web->id))->toBeNull()->and($this->ana->refresh()->grupo_id)->toBeNull();
});

test('el tablero es otra vista de los mismos grupos y se recuerda', function () {
    Livewire::test(ListGrupos::class)
        ->assertSet('vista', 'lista')->assertSee('En qué trabajan')
        ->callAction('cambiarVista');

    Livewire::test(ListGrupos::class)->assertSet('vista', 'tablero')
        ->assertSeeInOrder(['Sin grupo', 'Pablo', 'Móvil', 'Luis', 'Web', 'Ana', 'Mover a'])
        ->assertDontSee(['En qué trabajan', 'Pendiente', 'Jefe'])
        ->callAction('cambiarVista')->assertSee('En qué trabajan');

    // Sin grupos no hay columnas: queda el aviso de la lista.
    Grupo::query()->delete();
    Livewire::test(ListGrupos::class)->set('vista', 'tablero')->assertSee('Todavía no hay grupos')->assertActionHidden('cambiarVista');
});

test('en el tablero se mueve a varias personas a la vez', function () {
    $tablero = Livewire::test(ListGrupos::class)->set('vista', 'tablero');

    $tablero->call('moverVarias', [$this->pablo->id, $this->luis->id, $this->ana->id], $this->web->id)
        ->assertNotified('2 personas están ahora en Web')->assertSee('No queda nadie');
    expect($this->web->usuarios()->count())->toBe(3);

    $tablero->call('moverVarias', [$this->pablo->id, $this->luis->id])->assertNotified('2 personas se han quedado sin grupo');
    expect($this->web->usuarios()->pluck('name')->all())->toBe(['Ana']);

    // Si una no se puede mover, no se mueve ninguna.
    Livewire::test(ListGrupos::class)->call('moverVarias', [$this->pablo->id, $this->pendiente->id], $this->web->id)->assertNotFound();
    expect($this->pablo->refresh()->grupo_id)->toBeNull();
});

test('deshacer devuelve a cada persona al grupo de donde salió', function () {
    $mover = [[$this->pablo->id, $this->luis->id], $this->web->id];
    $deshacer = ['origenes' => [$this->pablo->id => null, $this->luis->id => $this->movil->id], 'destino' => $this->web->id];
    $grupos = fn () => [$this->pablo->refresh()->grupo_id, $this->luis->refresh()->grupo_id];

    $tablero = Livewire::test(ListGrupos::class)->set('vista', 'tablero')->call('moverVarias', ...$mover);
    app(NotificationMailbox::class)->flush();
    expect(app(NotificationMailbox::class)->pull()[0]['actions'][0])->toMatchArray(['label' => 'Deshacer', 'event' => 'deshacer-movimiento', 'eventData' => $deshacer]);

    $tablero->dispatch('deshacer-movimiento', ...$deshacer)->assertNotified('Movimiento deshecho');
    expect($grupos())->toBe([null, $this->movil->id]);

    // A quien se ha vuelto a mover se le deja donde está.
    $tablero->call('moverVarias', ...$mover)->call('mover', $this->pablo->id, $this->movil->id)
        ->dispatch('deshacer-movimiento', ...$deshacer);
    expect($grupos())->toBe([$this->movil->id, $this->movil->id]);

    // Y a quien venía de un grupo que ya no existe, también.
    $tablero->call('mover', $this->luis->id, $this->web->id);
    $this->movil->delete();
    $tablero->dispatch('deshacer-movimiento', origenes: [$this->luis->id => $this->movil->id], destino: $this->web->id)
        ->assertNotified('Ya no se puede deshacer');
    expect($this->luis->refresh()->grupo_id)->toBe($this->web->id);
});
