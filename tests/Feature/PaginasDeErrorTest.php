<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('los errores se explican en español y dan una salida', function (int $codigo, string $titulo) {
    config(['app.debug' => false]);
    Route::get('falla', fn () => abort($codigo));

    $this->get('falla')
        ->assertStatus($codigo)
        ->assertSee([$titulo, "Error {$codigo}", 'Ir al inicio'])
        ->assertSee('lang="es"', false);
})->with([
    [403, 'No tienes acceso a esta página'],
    [404, 'Esta página no existe'],
    [405, 'No se puede abrir esta página'],
    [419, 'La página ha caducado'],
    [429, 'Demasiados intentos seguidos'],
    [500, 'Algo ha fallado en el servidor'],
]);

test('un fallo inesperado no enseña sus detalles', function () {
    config(['app.debug' => false]);
    Route::get('falla', fn () => throw new RuntimeException('clave secreta'));

    $this->get('falla')->assertStatus(500)->assertSee('Algo ha fallado en el servidor')->assertDontSee('clave secreta');
});

test('en mantenimiento se ofrece comprobar de nuevo, no entrar', function () {
    Route::get('falla', fn () => abort(503));

    $this->get('falla?x=1')->assertSee(['Estamos actualizando la biblioteca', 'Comprobar de nuevo', url('falla?x=1')])->assertDontSee('Ir al inicio');
});

test('solo se ofrece volver a una página de aquí', function () {
    $this->get('no-existe', ['referer' => url('/admin/proyectos')])
        ->assertNotFound()->assertSee('Volver a la página anterior')->assertSee(url('/admin/proyectos'));

    foreach (['https://example.com/', url('/').'.example.com/', 'javascript:alert(1)', url('no-existe')] as $origen) {
        $this->get('no-existe', ['referer' => $origen])->assertNotFound()->assertDontSee('Volver a la página anterior');
    }
});

test('quien no es administrador ve por qué no entra', function () {
    $this->actingAs(User::factory()->create())->get('/admin/categorias')
        ->assertForbidden()->assertSee('No tienes acceso a esta página');
});

test('el aviso de sesión caducada está en español en todas las pantallas', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Tu sesión ha caducado');
    $this->actingAs(User::factory()->create());
    $this->get('/admin')->assertOk()->assertSee('Tu sesión ha caducado');
    $this->get('/settings/profile')->assertOk()->assertSee('Tu sesión ha caducado');
});
