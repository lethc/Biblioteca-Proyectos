<?php

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

function admin(): User
{
    return tap(User::factory()->create())->syncRoles('admin');
}

test('el registro web cifra la contraseña y deja la cuenta pendiente', function () {
    $this->post(route('register.store'), [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'secreta-123',
        'password_confirmation' => 'secreta-123',
    ])->assertSessionHasNoErrors();

    $ana = User::firstWhere('email', 'ana@example.com');

    expect($ana->getRawOriginal('password'))->not->toBe('secreta-123')
        ->and(Hash::check('secreta-123', $ana->password))->toBeTrue()
        ->and($ana->hasRole('practicante'))->toBeTrue()
        ->and($ana->estaAprobado())->toBeFalse();
});

test('el registro del panel cifra una sola vez y deja la cuenta pendiente', function () {
    Livewire::test(Register::class)
        ->fillForm([
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'secreta-123',
            'passwordConfirmation' => 'secreta-123',
        ])
        ->call('register')
        ->assertHasNoFormErrors();

    $ana = User::firstWhere('email', 'ana@example.com');

    expect(Hash::check('secreta-123', $ana->password))->toBeTrue()
        ->and($ana->estaAprobado())->toBeFalse();

    $this->get('/admin')->assertRedirect(route('dashboard'));
});

test('recuperar la contraseña la guarda cifrada', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'nueva-clave-1',
        'password_confirmation' => 'nueva-clave-1',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('nueva-clave-1', $user->refresh()->password))->toBeTrue();
});

test('una cuenta pendiente ve la espera en lugar del panel', function () {
    $this->actingAs(User::factory()->pendiente()->create());

    $this->get('/admin')->assertRedirect(route('dashboard'));
    $this->get('/admin/proyectos')->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertOk()->assertSee('pendiente de aprobación');
});

test('el login explica que la cuenta espera aprobación solo si la contraseña es correcta', function () {
    $user = User::factory()->pendiente()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasErrors(['data.email' => 'Tu cuenta todavía espera la aprobación de un administrador.']);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'otra'])
        ->call('authenticate')
        ->assertHasErrors(['data.email' => __('filament-panels::auth/pages/login.messages.failed')]);

    $this->assertGuest();
});

test('una cuenta aprobada entra al panel también en producción', function () {
    config(['app.env' => 'production']);

    $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
    $this->actingAs(admin())->get('/admin')->assertOk();
});

test('las cuentas que crea un administrador ya están aprobadas', function () {
    $this->actingAs(admin());

    $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreta-123']);

    expect($user->estaAprobado())->toBeTrue();
});

test('nadie se aprueba a sí mismo rellenando el formulario', function () {
    $user = User::create([
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'secreta-123',
        'aprobado_at' => now(),
    ]);

    expect($user->refresh()->estaAprobado())->toBeFalse();
});

test('el administrador aprueba, cambia el rol y retira el acceso', function () {
    $user = User::factory()->pendiente()->create();
    $this->actingAs(admin());

    Livewire::test(ListUsers::class)
        ->assertSee(['Por aprobar', $user->email])
        ->callAction(TestAction::make('aprobar')->arguments(['persona' => $user->id]))
        ->assertNotified('Cuenta aprobada')
        ->assertDispatched('refresh-sidebar')
        ->assertDontSee('Por aprobar');
    expect($user->refresh()->estaAprobado())->toBeTrue()->and($user->grupo_id)->toBeNull();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('cambiarRol')->arguments(['persona' => $user->id]), ['rol' => 'admin']);
    expect($user->refresh()->getRoleNames()->all())->toBe(['admin']);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('cambiarRol')->arguments(['persona' => $user->id]), ['rol' => 'practicante']);
    expect($user->refresh()->getRoleNames()->all())->toBe(['practicante'])
        ->and($user->estaAprobado())->toBeTrue();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('retirarAcceso')->arguments(['persona' => $user->id]));
    expect($user->refresh()->estaAprobado())->toBeFalse();
});

test('el Escritorio del administrador aprueba y asigna el grupo a la vez', function () {
    $grupo = Grupo::create(['nombre' => 'Desarrollo']);
    $ana = User::factory()->pendiente()->create(['name' => 'Ana Torres']);
    $aprobar = TestAction::make('aprobar')->arguments(['persona' => $ana->id]);
    $this->actingAs(admin());

    Livewire::test(Dashboard::class)
        ->assertSee(['1 cuenta por aprobar', 'Ana Torres', $ana->email])
        ->callAction($aprobar, ['grupo_id' => $grupo->id])
        ->assertHasNoFormErrors()
        ->assertNotified('Cuenta aprobada')
        ->assertDontSee(['1 cuenta por aprobar', 'Esperan tu aprobación'])
        // Ya tiene acceso, pero nada que hacer.
        ->assertSee('Ana no tiene tareas.');

    expect($ana->refresh()->estaAprobado())->toBeTrue()->and($ana->grupo_id)->toBe($grupo->id);
});

test('varias cuentas se aprueban de una vez desde «Usuarios»', function () {
    $grupo = Grupo::create(['nombre' => 'Desarrollo']);
    $cuentas = User::factory()->pendiente()->count(6)->create();
    $this->actingAs(admin());

    // En el Escritorio caben cinco: el resto, en la lista.
    Livewire::test(Dashboard::class)->assertSee('Ver las 6 cuentas')->assertSeeHtml('/admin/users#pendientes');

    // Salen todas marcadas; aquí se deja una fuera. Y no se cuela a quien ya tiene su grupo.
    $otra = User::factory()->create();
    Livewire::test(ListUsers::class)
        ->callAction('aprobarVarias', ['personas' => [$otra->id], 'grupo_id' => $grupo->id])->assertHasFormErrors();
    Livewire::test(ListUsers::class)
        ->mountAction('aprobarVarias')->assertSchemaStateSet(['personas' => User::pendientes()->orderBy('name')->pluck('id')->all()])
        ->fillForm(['personas' => $cuentas->skip(1)->pluck('id')->all(), 'grupo_id' => $grupo->id])
        ->callMountedAction()->assertHasNoFormErrors()->assertSee($cuentas[0]->email);

    expect(User::pendientes()->pluck('id')->all())->toBe([$cuentas[0]->id])
        ->and(User::where('grupo_id', $grupo->id)->count())->toBe(5)
        ->and($otra->refresh()->grupo_id)->toBeNull();
});

test('las cuentas por aprobar solo las ve un administrador', function () {
    User::factory()->pendiente()->create();
    $this->actingAs(User::factory()->create());

    $this->get('/admin')->assertOk()->assertDontSee(['por aprobar', 'Esperan tu aprobación']);
});

test('un administrador no puede quitarse el rol ni borrarse', function () {
    $this->actingAs($admin = admin());

    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('cambiarRol')->arguments(['persona' => $admin->id]));

    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->assertActionHidden(DeleteAction::class);
});

test('un practicante no puede editar ni borrar a un compañero', function () {
    $grupo = Grupo::create(['nombre' => 'Desarrollo']);
    [$ana, $luis] = User::factory()->count(2)->create(['grupo_id' => $grupo->id]);
    $this->actingAs($ana);

    $this->get("/admin/practicantes/{$luis->id}")->assertOk();
    // Editar y crear cuentas solo existe en «Usuarios», que es del administrador.
    $this->get("/admin/practicantes/{$luis->id}/edit")->assertNotFound();
    $this->get('/admin/practicantes/create')->assertNotFound();
    Livewire::test(EditUser::class, ['record' => $luis->id])->assertForbidden();
});

test('un practicante no entra en la gestión de usuarios ni de grupos', function () {
    $grupo = Grupo::create(['nombre' => 'Desarrollo']);
    [$ana, $luis] = User::factory()->count(2)->create();
    $this->actingAs($ana);

    foreach ([
        '/admin/users', '/admin/users/create', "/admin/users/{$luis->id}", "/admin/users/{$luis->id}/edit",
        '/admin/grupos', '/admin/grupos/create', "/admin/grupos/{$grupo->id}/edit",
    ] as $url) {
        $this->get($url)->assertForbidden();
    }
});

test('el administrador abre todas las pantallas de cuentas', function () {
    // Lo que se carga después de abrir la página también cuenta.
    Livewire::withoutLazyLoading();
    $grupo = Grupo::create(['nombre' => 'Desarrollo']);
    $luis = User::factory()->create(['grupo_id' => $grupo->id]);
    $this->actingAs(admin());

    foreach ([
        '/admin/users', '/admin/users/create', "/admin/users/{$luis->id}", "/admin/users/{$luis->id}/edit",
        '/admin/grupos', "/admin/grupos/{$grupo->id}/edit",
    ] as $url) {
        $this->get($url)->assertOk();
    }

    $this->get('/admin/practicantes')->assertRedirect('/admin/users');
    $this->get("/admin/practicantes/{$luis->id}")->assertRedirect("/admin/users/{$luis->id}");
});

test('la migración aprueba las cuentas existentes y cifra las contraseñas en claro', function () {
    $migracion = require database_path('migrations/2026_12_30_120000_add_aprobado_at_to_users_table.php');
    $claro = User::factory()->create();
    $cifrado = User::factory()->create();
    $hash = $cifrado->getRawOriginal('password');
    $migracion->down();
    DB::table('users')->where('id', $claro->id)->update(['password' => 'en-claro-1']);

    $migracion->up();

    expect(Hash::check('en-claro-1', $claro->refresh()->password))->toBeTrue()
        ->and($claro->estaAprobado())->toBeTrue()
        ->and($cifrado->refresh()->getRawOriginal('password'))->toBe($hash);
});

test('rechazar una cuenta la elimina y deja registrarse otra vez', function (string $pagina) {
    $nueva = User::factory()->unverified()->create(['name' => 'Nueva']);
    $nueva->forceFill(['aprobado_at' => null])->save();
    $rechazar = TestAction::make('rechazar')->arguments(['persona' => $nueva->id]);

    $this->actingAs(tap(User::factory()->create())->syncRoles('admin'));
    Livewire::test($pagina)->assertSee('Rechazar')
        ->callAction($rechazar)->assertNotified('Cuenta rechazada')->assertDispatched('refresh-sidebar')
        ->assertDontSee($nueva->email);

    expect(User::find($nueva->id))->toBeNull();
})->with(['Usuarios' => [ListUsers::class], 'Escritorio' => [Dashboard::class]]);

test('desde su perfil también se rechaza, y se vuelve a la lista', function () {
    $nueva = tap(User::factory()->create())->forceFill(['aprobado_at' => null]);
    $nueva->save();

    $this->actingAs(tap(User::factory()->create())->syncRoles('admin'));
    Livewire::test(ViewUser::class, ['record' => $nueva->id])->callAction('rechazar')->assertRedirect(UserResource::getUrl('index'));
    expect(User::find($nueva->id))->toBeNull();
});

test('no se rechaza a quien ya trabajó aquí ni a quien tiene acceso', function () {
    [$antigua, $conAcceso] = User::factory()->count(2)->create(['aprobado_at' => now()]);
    $proyecto = Proyecto::create(['user_id' => $antigua->id, 'nombre' => 'Agenda']);
    $antigua->forceFill(['aprobado_at' => null])->save();

    $this->actingAs(tap(User::factory()->create())->syncRoles('admin'));
    foreach ([$antigua, $conAcceso] as $persona) {
        Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('rechazar')->arguments(['persona' => $persona->id]))
            ->call('mountAction', 'rechazar', ['persona' => $persona->id])->call('callMountedAction');
    }
    Livewire::test(ListUsers::class)->assertSee('Acceso retirado')->assertDontSee(['Pidió entrar', 'Rechazar']);

    expect(User::find($antigua->id))->not->toBeNull()
        ->and(User::find($conAcceso->id))->not->toBeNull()
        ->and($proyecto->fresh())->not->toBeNull();
});

test('un practicante no puede rechazar cuentas', function () {
    $nueva = tap(User::factory()->create())->forceFill(['aprobado_at' => null]);
    $nueva->save();

    $this->actingAs(User::factory()->create(['aprobado_at' => now()]));
    Livewire::test(Dashboard::class)->call('mountAction', 'rechazar', ['persona' => $nueva->id])->call('callMountedAction');
    expect(User::find($nueva->id))->not->toBeNull();
});
