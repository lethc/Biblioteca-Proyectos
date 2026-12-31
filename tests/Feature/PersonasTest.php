<?php

use App\Filament\Resources\Grupos\Pages\CreateGrupo;
use App\Filament\Resources\Grupos\Pages\EditGrupo;
use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Grupo;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->web = Grupo::create(['nombre' => 'Web', 'color' => '#0ea5e9']);
    $this->movil = Grupo::create(['nombre' => 'Móvil', 'color' => '#22c55e']);
    $this->ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com', 'grupo_id' => $this->web->id]);
    $this->luis = User::factory()->create(['name' => 'Luis', 'email' => 'luis@example.com', 'grupo_id' => $this->web->id]);
    $this->jefe = User::factory()->create(['name' => 'Jefe'])->syncRoles('admin');
});

test('cada uno tiene una sola lista de personas en el menú', function (string $quien, string $suya, array $ajena) {
    $this->actingAs($this->{$quien})->get('/admin')->assertSee($suya)->assertDontSee($ajena, false);
})->with([
    'administrador' => ['jefe', 'Usuarios', ['Compañeros', '/admin/practicantes']],
    'practicante' => ['ana', 'Compañeros', ['Usuarios', '/admin/users']],
]);

test('las personas se buscan por nombre o por correo', function () {
    $this->actingAs($this->jefe);
    foreach (['Luis', 'luis@exam'] as $busqueda) {
        Livewire::test(ListUsers::class)->searchTable($busqueda)
            ->assertCanSeeTableRecords([$this->luis])->assertCanNotSeeTableRecords([$this->ana]);
    }

    expect(UserResource::getGlobalSearchResults('luis@exam')->sole()->title)->toBe('Luis')
        ->and(PracticanteResource::canGloballySearch())->toBeFalse();

    $marta = User::factory()->create(['name' => 'Marta', 'email' => 'marta@example.com', 'grupo_id' => $this->web->id]);
    $this->actingAs($this->ana);
    Livewire::test(ListPracticantes::class)->assertCanNotSeeTableRecords([$this->ana])
        ->searchTable('Luis')->assertCanSeeTableRecords([$this->luis])->assertCanNotSeeTableRecords([$marta]);
    expect(UserResource::canAccess())->toBeFalse()->and(PracticanteResource::canGloballySearch())->toBeTrue();
});

test('un practicante sin grupo no ve a los que tampoco lo tienen', function () {
    [$sola, $otra] = User::factory()->count(2)->create();
    $this->actingAs($sola);

    Livewire::test(ListPracticantes::class)
        ->assertCanNotSeeTableRecords([$otra, $this->ana])
        ->assertSee('Todavía no perteneces a un grupo');
    $this->get("/admin/practicantes/{$otra->id}")->assertNotFound();
});

test('los miembros se eligen desde el propio grupo', function () {
    $this->actingAs($this->jefe);

    Livewire::test(CreateGrupo::class)
        ->fillForm(['nombre' => 'Datos', 'miembros' => [$this->luis->id]])
        ->call('create')
        ->assertHasNoFormErrors();
    expect($this->luis->refresh()->grupo->nombre)->toBe('Datos');

    Livewire::test(EditGrupo::class, ['record' => $this->web->id])
        ->assertFormSet(['miembros' => [(string) $this->ana->id]])
        ->assertFormFieldExists('miembros', fn (Select $campo) => $campo->getOptions() === [
            $this->ana->id => 'Ana',
            $this->luis->id => 'Luis (ahora en Datos)',
        ])
        ->fillForm(['miembros' => [$this->luis->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    // Entra quien se eligió y sale quien se quitó. Los demás grupos no cambian.
    expect($this->luis->refresh()->grupo_id)->toBe($this->web->id)
        ->and($this->ana->refresh()->grupo_id)->toBeNull();
});

test('en un grupo no se puede meter a quien no tiene acceso ni a un administrador', function () {
    $nueva = User::factory()->pendiente()->create();
    $this->actingAs($this->jefe);

    foreach ([$nueva, $this->jefe] as $persona) {
        Livewire::test(EditGrupo::class, ['record' => $this->movil->id])
            ->fillForm(['miembros' => [$persona->id]])
            ->call('save')
            ->assertHasFormErrors();
        expect($persona->refresh()->grupo_id)->toBeNull();
    }
});

test('una cuenta también se aprueba desde su perfil', function () {
    $nueva = User::factory()->pendiente()->create();
    $this->actingAs($this->jefe);

    Livewire::test(ViewUser::class, ['record' => $nueva->id])
        ->callAction('aprobar', ['grupo_id' => $this->movil->id])
        ->assertHasNoFormErrors()
        ->assertActionHidden('aprobar');
    expect($nueva->refresh()->estaAprobado())->toBeTrue()->and($nueva->grupo_id)->toBe($this->movil->id);
});
