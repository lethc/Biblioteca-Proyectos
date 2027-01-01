<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(tap(User::factory()->create())->syncRoles('admin'));
    $this->ana = User::factory()->create(['email' => 'ana@example.com']);
});

test('el administrador crea una cuenta que ya puede entrar', function () {
    Livewire::test(ListUsers::class)
        ->callAction('crear')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'required', 'password' => 'required']);

    Livewire::test(ListUsers::class)
        ->mountAction('crear')
        ->assertMountedActionModalDontSee('Déjalo vacío para conservar la contraseña actual.')
        ->fillForm(['name' => 'Luis', 'email' => 'luis@example.com', 'password' => 'una-clave-larga'])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertSet('elegido', User::firstWhere('email', 'luis@example.com')->id);

    $luis = User::firstWhere('email', 'luis@example.com');
    expect($luis->hasRole('practicante'))->toBeTrue()
        ->and($luis->estaAprobado())->toBeTrue()
        ->and(Hash::check('una-clave-larga', $luis->password))->toBeTrue();
});

test('un correo que ya existe se avisa en el formulario', function () {
    Livewire::test(ListUsers::class)
        ->callAction('crear', ['name' => 'Otra Ana', 'email' => 'ana@example.com', 'password' => 'una-clave-larga'])
        ->assertHasFormErrors(['email' => 'unique']);

    expect(User::where('name', 'Otra Ana')->exists())->toBeFalse();
});

test('al editar se conservan la contraseña y el correo, y no se acepta el de otra cuenta', function (string $pagina) {
    User::factory()->create(['email' => 'luis@example.com']);
    $clave = $this->ana->password;
    [$editar, $datos] = $pagina === ListUsers::class
        ? [TestAction::make('editar')->arguments(['persona' => $this->ana->id]), []]
        : ['edit', ['record' => $this->ana->id]];

    Livewire::test($pagina, $datos)
        ->mountAction($editar)
        ->assertMountedActionModalSee('Déjalo vacío para conservar la contraseña actual.')
        ->fillForm(['name' => 'Ana María'])
        ->callMountedAction()
        ->assertHasNoFormErrors();
    Livewire::test($pagina, $datos)
        ->callAction($editar, ['email' => 'luis@example.com'])
        ->assertHasFormErrors(['email' => 'unique']);

    expect($this->ana->refresh()->only('name', 'email', 'password'))->toBe(['name' => 'Ana María', 'email' => 'ana@example.com', 'password' => $clave]);
})->with(['la ficha' => [ListUsers::class], 'el perfil' => [ViewUser::class]]);
