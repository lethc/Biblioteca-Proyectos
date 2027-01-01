<?php

use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Proyectos\Schemas\ProyectoForm;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo('2027-01-31 12:00');
    $grupo = Grupo::create(['nombre' => 'Web']);
    $this->ana = User::factory()->create(['name' => 'Ana Torres', 'grupo_id' => $grupo->id]);
    $this->luis = User::factory()->create(['name' => 'Luis Rojas', 'grupo_id' => $grupo->id]);
    $this->diego = User::factory()->create(['name' => 'Diego Salas']);
    $this->jefe = User::factory()->create()->syncRoles('admin');
    $this->actingAs($this->ana);
});

test('se elige con un clic a la gente del grupo, y se puede sumar a otra persona', function () {
    Livewire::test(CreateProyecto::class)
        ->assertFormFieldExists('companeros', fn (ToggleButtons $campo) => array_keys($campo->getOptions()) === [$this->luis->id])
        ->assertFormFieldExists('miembros', fn (Select $campo) => array_keys($campo->getOptions()) === [$this->diego->id])
        ->fillForm(['nombre' => 'Agenda', 'companeros' => [$this->luis->id], 'miembros' => [$this->diego->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::sole()->miembros->modelKeys())->toEqualCanonicalizing([$this->luis->id, $this->diego->id]);
});

test('no se cuela como compañero alguien de fuera del grupo', function () {
    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda', 'companeros' => [$this->diego->id]])
        ->call('create')
        ->assertHasFormErrors(['companeros.0']);

    expect(Proyecto::count())->toBe(0);
});

test('quien no tiene grupo elige de la lista', function () {
    $this->actingAs($this->diego);

    Livewire::test(CreateProyecto::class)
        ->assertFormFieldHidden('companeros')
        ->assertFormFieldVisible('miembros')
        ->assertDontSee('Otra persona');
});

test('al administrador se le ofrece el grupo del responsable que elige', function () {
    $this->actingAs($this->jefe);

    Livewire::test(CreateProyecto::class)
        ->assertFormFieldHidden('companeros')
        ->set('data.user_id', $this->ana->id)
        ->assertFormFieldExists('companeros', fn (ToggleButtons $campo) => array_keys($campo->getOptions()) === [$this->luis->id])
        ->set('data.companeros', [$this->luis->id])
        // Con otro responsable, los compañeros marcados ya no valen.
        ->set('data.user_id', $this->diego->id)
        ->assertFormSet(['companeros' => []]);
});

test('el plazo pone las fechas desde hoy', function (string $plazo, ?string $inicio, ?string $entrega) {
    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda', 'plazo' => $plazo])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::sole()->fecha_inicio?->toDateString())->toBe($inicio)
        ->and(Proyecto::sole()->fecha_fin?->toDateString())->toBe($entrega);
})->with([
    ['dos-semanas', '2027-01-31', '2027-02-14'],
    // Febrero no tiene 31: se queda en su último día.
    ['un-mes', '2027-01-31', '2027-02-28'],
    ['tres-meses', '2027-01-31', '2027-04-30'],
    ['ninguno', null, null],
]);

test('el plazo dice en qué fechas queda', function () {
    Livewire::test(CreateProyecto::class)
        ->assertDontSee('Del 31 de enero')
        ->set('data.plazo', 'dos-semanas')
        ->assertSee('Del 31 de enero al 14 de febrero.');
});

test('con otra fecha se escriben las dos, y la entrega no puede ir antes', function () {
    Livewire::test(CreateProyecto::class)
        ->assertFormFieldHidden('fecha_fin')
        ->set('data.plazo', 'otro')
        ->assertFormFieldVisible('fecha_fin')
        ->fillForm(['nombre' => 'Agenda', 'fecha_inicio' => '2027-02-10', 'fecha_fin' => '2027-02-01'])
        ->call('create')
        ->assertHasFormErrors(['fecha_fin'])
        ->fillForm(['fecha_fin' => '2027-03-01'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::sole()->fecha_fin->toDateString())->toBe('2027-03-01');
});

test('avisa si ya hay un proyecto con ese nombre, pero deja crearlo', function () {
    $otro = Proyecto::create(['user_id' => $this->diego->id, 'nombre' => 'Gestión <b>Médica</b>']);

    Livewire::test(CreateProyecto::class)
        ->set('data.nombre', 'Gestión')
        ->assertDontSee('Ya existe')
        ->set('data.nombre', 'gestion <b>medica</b>')
        ->assertSee('Ya existe «Gestión <b>Médica</b>», de Diego Salas.')
        ->assertSeeHtml(ProyectoResource::getUrl('vista', ['record' => $otro]))
        ->assertDontSeeHtml('<b>Médica</b>')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::count())->toBe(2);
});

test('las categorías son botones mientras quepan', function () {
    $tipo = fn (string $clase) => Livewire::test(CreateProyecto::class)
        ->assertFormFieldExists('categoria_id', fn ($campo) => $campo instanceof $clase);

    Categoria::query()->delete();
    Livewire::test(CreateProyecto::class)->assertFormFieldHidden('categoria_id');

    Categoria::create(['nombre' => 'Cliente']);
    $tipo(ToggleButtons::class);

    foreach (range(1, 8) as $n) {
        Categoria::create(['nombre' => "Otra {$n}"]);
    }
    $tipo(Select::class);
});

test('todos los plazos que se ofrecen se pueden guardar', function () {
    Livewire::test(CreateProyecto::class)->assertFormFieldExists('plazo', function (ToggleButtons $campo) {
        foreach (array_diff(array_keys($campo->getOptions()), ['otro', 'ninguno']) as $plazo) {
            expect(ProyectoForm::fechasDelPlazo($plazo)[1])->not->toBeNull();
        }

        return true;
    });
});
