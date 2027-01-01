<?php

use App\Enums\Estado;
use App\Filament\Resources\Grupos\GrupoResource;
use App\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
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

test('la ficha de un grupo enseña su gente y sus proyectos abiertos', function () {
    $agenda = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda', 'estado' => Estado::EnProgreso, 'fecha_fin' => RoadmapItem::hoy()]);
    // Es de los dos grupos: participa alguien de cada uno.
    $agenda->miembros()->attach($this->luis);
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Parado', 'estado' => Estado::Pausado])
        ->roadmapItems()->create(['titulo' => 'Tarde', 'estado' => Estado::EnProgreso, 'fecha_fin' => now()->subWeek()]);
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Terminado', 'estado' => Estado::Completado]);

    // Sin elegir, la primera por orden alfabético.
    Livewire::test(ListGrupos::class)
        ->assertSeeInOrder(['Móvil', 'Web', 'Sin grupo', 'Crear grupo', 'Personas', 'Luis', 'En qué trabajan', 'Agenda'])
        ->assertDontSee(['Páginas y paneles', 'Parado', 'Pendiente', 'Todavía no hay grupos'])
        ->assertViewHas('abierta', false)
        ->set('elegido', (string) $this->web->id)->assertViewHas('abierta', true);
    Livewire::withQueryParams(['grupo' => $this->web->id])->test(ListGrupos::class)
        ->assertSeeInOrder(['Páginas y paneles', 'Personas', 'Ana', 'En qué trabajan', 'Agenda', 'Entrega hoy', 'Parado', '1 tarea atrasada', 'En pausa', 'Borrar el grupo'])
        ->assertDontSee('Terminado');
    Livewire::withQueryParams(['grupo' => ListGrupos::SUELTOS])->test(ListGrupos::class)
        ->assertSeeInOrder(['Personas', 'Pablo'])
        ->assertDontSee(['En qué trabajan', 'Borrar el grupo', 'Pendiente']);

    Grupo::query()->delete();
    User::query()->whereKeyNot($this->jefe->id)->delete();
    Livewire::withQueryParams([])->test(ListGrupos::class)->assertSee('Todavía no hay grupos');
});

test('la dirección abre un grupo, y una mal escrita no rompe la página', function () {
    $this->get(GrupoResource::getUrl('index', ['grupo' => $this->web->id]))->assertSee('Páginas y paneles');

    foreach (['grupo=999', 'grupo=zz', 'grupo[]=1', 'grupo[a][b]=1', 'grupo='] as $mala) {
        $this->get(GrupoResource::getUrl('index')."?{$mala}")->assertOk()->assertDontSee('Páginas y paneles');
    }

    expect(GrupoResource::getGlobalSearchResults('web')->sole()->url)->toBe(GrupoResource::getUrl('index', ['grupo' => $this->web->id]));
});

test('se mueve a una persona sin salir de la ficha', function () {
    Livewire::test(ListGrupos::class)
        ->call('mover', $this->pablo->id, $this->web->id)->assertNotified('Pablo está ahora en Web')
        ->call('mover', $this->ana->id, $this->movil->id)
        ->call('mover', $this->luis->id)->assertNotified('Luis se ha quedado sin grupo');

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

test('al elegir un nombre, esa persona pasa al grupo', function () {
    Livewire::test(ListGrupos::class)
        ->set('elegido', (string) $this->web->id)
        // Sale quien tiene acceso y no está ya en el grupo, y de dónde vendría.
        ->assertFormFieldExists('nueva', 'anadir', fn (Select $campo) => $campo->getOptions() === [
            $this->luis->id => 'Luis (ahora en Móvil)',
            $this->pablo->id => 'Pablo',
        ])
        ->set('nueva', $this->luis->id)
        ->assertNotified('Luis está ahora en Web')
        ->assertSet('nueva', null);
    expect($this->luis->refresh()->grupo_id)->toBe($this->web->id);

    foreach ([$this->pendiente, $this->jefe] as $persona) {
        Livewire::test(ListGrupos::class)->set('nueva', $persona->id)->assertNotFound();
        expect($persona->refresh()->grupo_id)->toBeNull();
    }
});

test('un grupo nuevo estrena color y se abre su ficha', function () {
    Livewire::test(ListGrupos::class)
        ->mountAction('crear')->assertSchemaStateSet(['color' => '#f59e0b'])
        ->fillForm(['nombre' => 'Datos', 'color' => 'red; position: fixed'])->callMountedAction()->assertHasFormErrors(['color'])
        ->fillForm(['color' => '#22c55e'])->callMountedAction()->assertHasNoFormErrors()
        ->assertSet('elegido', Grupo::firstWhere('nombre', 'Datos')->id)
        ->assertSee('Todavía no hay nadie en este grupo.');

    expect(Grupo::firstWhere('nombre', 'Datos')->color)->toBe('#22c55e');
});

test('se editan los datos de un grupo en una ventana', function () {
    Livewire::test(ListGrupos::class)
        ->callAction(TestAction::make('editar')->arguments(['grupo' => $this->web->id]), ['nombre' => 'Desarrollo web'])
        ->assertHasNoFormErrors();

    expect($this->web->refresh()->nombre)->toBe('Desarrollo web')->and($this->ana->refresh()->grupo_id)->toBe($this->web->id);
});

test('al borrar un grupo se dice quién se queda sin él', function () {
    expect($this->web->avisoAlEliminar())->toStartWith('Ana se quedará sin grupo.');
    $this->pablo->update(['grupo_id' => $this->web->id]);

    Livewire::test(ListGrupos::class)
        ->set('elegido', (string) $this->web->id)
        ->mountAction(TestAction::make('borrar')->arguments(['grupo' => $this->web->id]))
        ->assertMountedActionModalSee('Ana y Pablo se quedarán sin grupo.')
        ->callMountedAction()->assertNotified('Grupo borrado')->assertSet('elegido', null);

    expect(Grupo::find($this->web->id))->toBeNull()->and($this->ana->refresh()->grupo_id)->toBeNull();
});
