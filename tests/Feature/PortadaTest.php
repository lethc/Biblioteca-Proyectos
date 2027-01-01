<?php

use App\Models\Proyecto;
use App\Models\User;

test('la portada invita a entrar y no enseña los proyectos', function () {
    Proyecto::create(['user_id' => User::factory()->create()->id, 'nombre' => 'Proyecto reservado']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Los proyectos de tu empresa, documentados')
        ->assertSee(route('filament.admin.auth.login'))
        ->assertSee(route('filament.admin.auth.register'))
        ->assertDontSee('Proyecto reservado')
        ->assertDontSee('Laravel Starter Kit');
});

test('la portada lleva al panel a quien ya entró', function () {
    $user = User::factory()->create();
    $user->forceFill(['aprobado_at' => now()])->save();

    $this->actingAs($user)->get(route('home'))
        ->assertSee('Ir a mis proyectos')
        ->assertSee(route('filament.admin.pages.dashboard'))
        ->assertDontSee('Crear cuenta');
});

test('la aplicación está en español', function () {
    expect(app()->getLocale())->toBe('es');

    $this->get(route('filament.admin.auth.login'))
        ->assertOk()
        ->assertDontSee('Sign in')
        ->assertDontSee('Email address');

    $this->get(route('login'))->assertSee('Entra en tu cuenta');

    $this->post(route('login.store'), ['email' => 'nadie@prueba.test', 'password' => 'x'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    $this->actingAs(User::factory()->create())
        ->get('/no-existe')->assertNotFound()->assertSee('Esta página no existe');
});

test('cada texto de Laravel tiene su traducción', function () {
    $claves = fn (string $idioma, string $archivo) => collect(
        require $idioma === 'es' ? lang_path("es/$archivo.php") : base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/$archivo.php")
    )->dot()->keys()->reject(fn (string $clave) => str_starts_with($clave, 'custom') || str_starts_with($clave, 'attributes'));

    foreach (['auth', 'pagination', 'passwords', 'validation'] as $archivo) {
        expect($claves('en', $archivo)->diff($claves('es', $archivo))->values()->all())->toBe([]);
    }
});
