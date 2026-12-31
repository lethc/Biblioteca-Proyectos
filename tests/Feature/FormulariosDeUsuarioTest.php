<?php

use App\Filament\Resources\Practicantes\Pages\CreatePracticante;
use App\Filament\Resources\Practicantes\Pages\EditPracticante;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(tap(User::factory()->create())->syncRoles('admin'));
    $this->ana = User::factory()->create(['email' => 'ana@example.com']);
});

test('el administrador crea un usuario o un practicante con el mismo formulario', function (string $pagina) {
    Livewire::test($pagina)
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'required', 'password' => 'required']);

    Livewire::test($pagina)
        ->assertDontSee('Déjalo vacío para conservar la contraseña actual.')
        ->fillForm(['name' => 'Luis', 'email' => 'luis@example.com', 'password' => 'una-clave-larga'])
        ->call('create')
        ->assertHasNoFormErrors();

    $luis = User::firstWhere('email', 'luis@example.com');
    expect($luis->hasRole('practicante'))->toBeTrue()->and($luis->estaAprobado())->toBeTrue();
})->with([[CreateUser::class], [CreatePracticante::class]]);

test('un correo que ya existe se avisa en el formulario', function (string $pagina) {
    Livewire::test($pagina)
        ->fillForm(['name' => 'Otra Ana', 'email' => 'ana@example.com', 'password' => 'una-clave-larga'])
        ->call('create')
        ->assertHasFormErrors(['email' => 'unique']);

    expect(User::where('name', 'Otra Ana')->exists())->toBeFalse();
})->with([[CreateUser::class], [CreatePracticante::class]]);

test('al editar se conserva el correo propio y no se acepta el de otra cuenta', function (string $pagina) {
    User::factory()->create(['email' => 'luis@example.com']);

    Livewire::test($pagina, ['record' => $this->ana->id])
        ->assertSee('Déjalo vacío para conservar la contraseña actual.')
        ->fillForm(['name' => 'Ana María'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['email' => 'luis@example.com'])
        ->call('save')
        ->assertHasFormErrors(['email' => 'unique']);

    expect($this->ana->refresh()->only('name', 'email'))->toBe(['name' => 'Ana María', 'email' => 'ana@example.com']);
})->with([[EditUser::class], [EditPracticante::class]]);
