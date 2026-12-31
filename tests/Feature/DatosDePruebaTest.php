<?php

use App\Enums\Estado;
use App\Models\Grupo;
use App\Models\Pagina;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\Tecnologia;
use App\Models\User;
use App\Support\RichTextRenderer;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('archivos'));

test('crea personas, proyectos y tareas en todas las situaciones', function () {
    $this->artisan('datos:prueba')->assertSuccessful();

    expect(User::role('admin')->count())->toBe(1)
        ->and(User::query()->pendientes()->count())->toBe(2)
        ->and(Proyecto::distinct()->count('estado'))->toBe(count(Estado::cases()))
        ->and(RoadmapItem::distinct()->count('estado'))->toBe(count(Estado::cases()))
        ->and(RoadmapItem::query()->atrasadas()->count())->toBeGreaterThan(0)
        ->and(Proyecto::whereNull('categoria_id')->count())->toBe(0)
        ->and(Pagina::firstWhere('titulo', 'Decisiones')->versiones()->count())->toBe(2)
        ->and(now()->isToday())->toBeTrue()
        ->and(auth()->check())->toBeFalse();

    // Diez días previstos. Trece entre el primero y el último, menos los cuatro en pausa.
    $tarea = RoadmapItem::firstWhere('titulo', 'Lectura del código QR');
    expect($tarea->diasPrevistos())->toBe(10)->and($tarea->diasReales())->toBe(9);

    // El perfil solo muestra los textos con el formato del editor.
    $ana = User::firstWhere('email', 'ana@prueba.test');
    expect(RichTextRenderer::render($ana->bio))->toContain('<strong>desarrollo web</strong>')
        ->and(RichTextRenderer::render($ana->experiencia))->toContain('Prácticas en Devioz');

    // Nada queda anotado en el futuro.
    expect(RoadmapItem::where('created_at', '>', now())->exists())->toBeFalse();
});

test('se pueden repetir y quitar sin tocar lo demás', function () {
    $user = User::factory()->create();
    $php = Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']);
    $user->tecnologias()->attach($php);
    $propio = Proyecto::create(['user_id' => $user->id, 'nombre' => 'Proyecto propio']);
    $grupo = Grupo::create(['nombre' => 'Desarrollo web']);

    $this->artisan('datos:prueba')->assertSuccessful();
    $total = User::count();

    $this->artisan('datos:prueba')->expectsConfirmation('¿Continuar?', 'yes')->assertSuccessful();
    expect(User::count())->toBe($total);

    $this->artisan('datos:prueba --borrar')->expectsConfirmation('¿Continuar?', 'yes')->assertSuccessful();

    expect(User::pluck('id')->all())->toBe([$user->id])
        ->and(Proyecto::pluck('id')->all())->toBe([$propio->id])
        ->and(Grupo::pluck('id')->all())->toBe([$grupo->id])
        ->and(Tecnologia::pluck('id')->all())->toBe([$php->id])
        ->and(Storage::disk('archivos')->allFiles())->toBe([]);
});

test('no se crean en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('datos:prueba')->assertFailed();

    expect(User::count())->toBe(0);
});

test('los textos de prueba están como los guarda el editor', function () {
    // Si no, el editor los reescribe al abrirlos y la página avisa de cambios que nadie ha hecho.
    $this->artisan('datos:prueba')->assertSuccessful();

    expect(Proyecto::where('objetivo', 'like', '%<li>%')->pluck('objetivo'))->not->toBeEmpty()
        ->each->not->toMatch('/<li>(?!<p>)/');
});
