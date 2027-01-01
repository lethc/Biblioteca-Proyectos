<?php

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
    Livewire::test(ListUsers::class)->set('buscar', 'web')->assertSee(['Luís', 'Ana'])->assertDontSee('Jefe')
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

test('una cuenta también se aprueba desde su perfil', function () {
    $nueva = User::factory()->pendiente()->create();
    $this->actingAs($this->jefe);

    Livewire::test(ViewUser::class, ['record' => $nueva->id])
        ->callAction('aprobar', ['grupo_id' => $this->movil->id])
        ->assertHasNoFormErrors()
        ->assertActionHidden('aprobar');
    expect($nueva->refresh()->estaAprobado())->toBeTrue()->and($nueva->grupo_id)->toBe($this->movil->id);
});

test('el índice ordena a los usuarios por grupos y la ficha dice en qué está cada uno', function () {
    User::factory()->pendiente()->create(['name' => 'Nueva']);
    User::factory()->create(['name' => 'Suelto']);
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $proyecto->miembros()->attach($this->luis);
    $tarea = $proyecto->roadmapItems()->create(['titulo' => 'Dibujar el calendario', 'responsable_id' => $this->ana->id]);
    $this->actingAs($this->jefe);

    Livewire::test(ListUsers::class)
        ->assertSeeInOrder(['Por aprobar', 'Nueva', 'Web', 'Ana', 'Luis', 'Sin grupo', 'Suelto', 'Administradores', 'Jefe', '(tú)', 'Su cuenta', 'Pidió entrar'])
        ->assertDontSee(['Aprobar varias', 'En qué está']);
    Livewire::withQueryParams(['usuario' => $this->ana->id])->test(ListUsers::class)
        ->assertSeeInOrder([$this->ana->email, 'Su cuenta', 'Puede entrar', 'En qué está', '1 proyecto, 1 a su cargo', 'Dibujar el calendario', 'Agenda', 'Le toca ahora', 'Perfil al', 'Borrar la cuenta'])
        ->mountAction(TestAction::make('verTarea')->arguments(['tarea' => $tarea->id]))->assertSee('Dibujar el calendario')
        ->unmountAction()
        ->set('elegido', (string) $this->jefe->id)
        ->assertSee('No puedes cambiar tu propio rol.')->assertDontSee('Borrar la cuenta');

    // Las que crea un administrador nacen aprobadas; esta se registra sola.
    User::factory()->pendiente()->createQuietly();
    Livewire::withQueryParams([])->test(ListUsers::class)->assertSee('Aprobar varias');

    $this->get(UserResource::getUrl('index', ['usuario' => $this->luis->id]))->assertSee($this->luis->email);
    $this->get(UserResource::getUrl('index').'?usuario[]=1')->assertOk()->assertSee('Pidió entrar');
});

test('el grupo de una persona se cambia en su ficha', function () {
    $nueva = User::factory()->pendiente()->create();
    $this->actingAs($this->jefe);

    Livewire::test(ListUsers::class)
        ->call('mover', $this->ana->id, $this->movil->id)->assertNotified('Ana está ahora en Móvil')
        ->call('mover', $this->luis->id)->assertNotified('Luis se ha quedado sin grupo');
    expect($this->ana->refresh()->grupo_id)->toBe($this->movil->id)->and($this->luis->refresh()->grupo_id)->toBeNull();

    // Quien aún no tiene acceso recibe su grupo al aprobarlo.
    Livewire::test(ListUsers::class)->call('mover', $nueva->id, $this->movil->id)->assertNotFound();
});
