<?php

use App\Filament\Resources\Grupos\Pages\CreateGrupo;
use App\Filament\Resources\Grupos\Pages\EditGrupo;
use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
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
    $this->luis->update(['name' => 'Luís']);
    foreach (['luis', 'LUÍS', 'luis@exam'] as $busqueda) {
        Livewire::test(ListUsers::class)->set('buscar', $busqueda)->assertSee($this->luis->email)->assertDontSee($this->ana->email);
    }
    Livewire::test(ListUsers::class)->set('buscar', 'web')->assertSee([$this->luis->email, $this->ana->email])->assertDontSee($this->jefe->email)
        ->set('buscar', 'nadie así')->assertSee('Nadie coincide con «nadie así».');
    $this->luis->update(['name' => 'Luis']);

    expect(UserResource::getGlobalSearchResults('luis@exam')->sole()->title)->toBe('Luis')
        ->and(PracticanteResource::canGloballySearch())->toBeFalse();

    $this->actingAs($this->ana);
    expect(UserResource::canAccess())->toBeFalse()
        ->and(PracticanteResource::canGloballySearch())->toBeTrue()
        ->and(PracticanteResource::getGlobalSearchResults('luis')->sole()->title)->toBe('Luis');
});

test('un practicante sin grupo no ve a los que tampoco lo tienen', function () {
    [$sola, $otra] = User::factory()->count(2)->create();
    $this->actingAs($sola);

    Livewire::test(ListPracticantes::class)
        ->assertDontSee([$otra->email, $this->ana->email])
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

test('los usuarios salen por grupos, con lo que tiene cada uno entre manos', function () {
    $nueva = User::factory()->pendiente()->create(['name' => 'Nueva']);
    $suelto = User::factory()->create(['name' => 'Suelto']);
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $proyecto->miembros()->attach($this->luis);
    $proyecto->roadmapItems()->create(['titulo' => 'Dibujar el calendario', 'responsable_id' => $this->ana->id]);
    $this->actingAs($this->jefe);

    $pagina = Livewire::test(ListUsers::class)
        ->assertSeeInOrder(['Por aprobar', 'Nueva', 'Pidió entrar', 'Web', '2 personas', 'Ana', 'Dibujar el calendario', 'Le toca, en Agenda', '1 proyecto, 1 a su cargo', 'Luis', 'Sin grupo', 'Suelto', 'Administradores', 'Jefe', '(tú)'])
        ->assertDontSee(['Móvil', 'Aprobar varias'])
        ->assertSeeHtml(UserResource::getUrl('edit', ['record' => $this->ana]));

    $pagina->mountAction(TestAction::make('verTarea')->arguments(['tarea' => $proyecto->roadmapItems()->sole()->id]))->assertSee('Dibujar el calendario');
    // Las que crea un administrador nacen aprobadas; esta se registra sola.
    User::factory()->pendiente()->createQuietly();
    Livewire::test(ListUsers::class)->assertSee('Aprobar varias');
});
