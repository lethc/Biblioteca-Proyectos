<?php

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->luis = User::factory()->create(['name' => 'Luis']);
    $this->jefe = User::factory()->create()->syncRoles('admin');
});

test('un practicante crea su proyecto con el equipo en un solo paso', function () {
    $this->actingAs($this->ana);

    Livewire::test(CreateProyecto::class)
        ->assertFormFieldDoesNotExist('user_id')
        ->fillForm(['nombre' => 'Agenda', 'miembros' => [$this->luis->id]])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified('Proyecto creado')
        ->assertRedirect(ProyectoResource::getUrl('vista', ['record' => Proyecto::sole()]));

    $proyecto = Proyecto::sole();
    expect($proyecto->user_id)->toBe($this->ana->id)
        ->and($proyecto->miembros->modelKeys())->toBe([$this->luis->id])
        ->and($proyecto->isGrupal())->toBeTrue()
        ->and($proyecto->estado)->toBe(Estado::Pendiente)
        ->and($proyecto->backend_responsable_id)->toBe($this->ana->id);
});

test('el administrador dice quién es el responsable', function () {
    $this->actingAs($this->jefe);

    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda'])
        ->call('create')
        ->assertHasFormErrors(['user_id' => 'required'])
        // Si también se elige como miembro, no se cuenta dos veces.
        ->fillForm(['user_id' => $this->ana->id, 'miembros' => [$this->ana->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::sole()->user_id)->toBe($this->ana->id)->and(Proyecto::sole()->isIndividual())->toBeTrue();
});

test('quien tiene la cuenta por aprobar no se puede elegir', function () {
    $nuevo = User::factory()->create();
    $nuevo->forceFill(['aprobado_at' => null])->save();
    $this->actingAs($this->jefe);

    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda', 'user_id' => $nuevo->id])
        ->call('create')
        ->assertHasFormErrors(['user_id']);
});

test('un proyecto individual puede sumar compañeros después', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->assertFormFieldHidden('backend_responsable_id')
        ->fillForm(['miembros' => [$this->luis->id]])
        ->assertFormFieldVisible('backend_responsable_id')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->fresh()->isGrupal())->toBeTrue()->and($proyecto->participa($this->luis))->toBeTrue();
});

test('se puede editar un proyecto con un miembro que ya no tiene acceso', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $proyecto->miembros()->attach($this->luis);
    $this->luis->forceFill(['aprobado_at' => null])->save();
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->assertFormFieldExists('miembros', fn (Select $campo) => $campo->getOptionLabels() === [$this->luis->id => 'Luis'])
        ->fillForm(['nombre' => 'Agenda 2'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->refresh()->nombre)->toBe('Agenda 2')->and($proyecto->miembros->modelKeys())->toBe([$this->luis->id]);
});

test('se puede editar el proyecto que creó un administrador para sí', function () {
    $proyecto = Proyecto::create(['user_id' => $this->jefe->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->jefe);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->fillForm(['nombre' => 'Agenda 2'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->refresh()->nombre)->toBe('Agenda 2')->and($proyecto->user_id)->toBe($this->jefe->id);
});

test('las tecnologías de la base de datos no se llaman de backend', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])->assertFormFieldExists(
        'database_tecnologias',
        fn (Select $campo) => $campo->getLabel() === 'Tecnologías de la base de datos',
    );
});
