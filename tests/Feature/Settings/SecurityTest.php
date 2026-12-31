<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('el menú del panel lleva a cambiar la contraseña', function () {
    $user = User::factory()->create();
    $user->forceFill(['aprobado_at' => now()])->save();

    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertSee(route('security.edit'))
        ->assertSee('Cambiar la contraseña');

    $this->get(route('security.edit'))->assertOk()->assertSee('Contraseña actual');
});

test('cambiar la contraseña no cierra la sesión del panel', function () {
    $user = User::factory()->create();
    $user->forceFill(['aprobado_at' => now()])->save();

    $this->actingAs($user)->get(route('filament.admin.pages.dashboard'))->assertOk();

    Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword')
        ->assertHasNoErrors();

    $this->get(route('filament.admin.pages.dashboard'))->assertOk();
});

test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasNoErrors();

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasErrors(['current_password']);
});
