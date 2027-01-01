<?php

use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Models\Categoria;
use App\Models\Proyecto;
use App\Models\ProyectoImagen;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Ana Torres']);
    $this->actingAs($this->ana);
});

function proyectoCompleto(User $responsable, string $nombre): Proyecto
{
    $proyecto = Proyecto::create([
        'user_id' => $responsable->id,
        'categoria_id' => Categoria::firstOrCreate(['nombre' => 'Cliente'], ['color' => '#00D084'])->id,
        'nombre' => $nombre,
        'fecha_fin' => now()->setDate(2027, 1, 4),
    ]);
    $proyecto->miembros()->attach(User::factory()->count(2)->create());
    $proyecto->tecnologias()->attach(Tecnologia::firstOrCreate(['nombre' => 'Laravel'], ['slug' => 'laravel']), ['area' => 'backend']);
    $proyecto->roadmapItems()->createMany([['titulo' => 'Una', 'progreso' => 50], ['titulo' => 'Dos', 'progreso' => 100]]);

    return $proyecto;
}

test('los proyectos se ven como tarjetas con lo principal', function () {
    $this->travelTo('2027-02-01');
    $conImagen = proyectoCompleto($this->ana, 'Control de inventario');
    ProyectoImagen::create(['proyecto_id' => $conImagen->id, 'ruta' => 'proyectos/imagenes/b.png', 'orden' => 2]);
    ProyectoImagen::create(['proyecto_id' => $conImagen->id, 'ruta' => 'proyectos/imagenes/a.png', 'orden' => 1]);
    proyectoCompleto($this->ana, 'Agenda de citas');

    $this->get('/admin/proyectos')
        ->assertOk()
        ->assertSee(['Control de inventario', 'Cliente', 'Laravel', '75 %', 'Era para el 4 ene', 'Ver como lista'])
        ->assertSeeTextInOrder(['Responsable: Ana Torres', ', con '])
        ->assertSee(route('archivos.ver', 'proyectos/imagenes/a.png'), false)
        ->assertDontSee(route('archivos.ver', 'proyectos/imagenes/b.png'), false)
        ->assertSeeText('AC');
});

test('se cambia a la lista y se recuerda, sin perder la búsqueda', function () {
    proyectoCompleto($this->ana, 'Agenda');
    proyectoCompleto($this->ana, 'Chat');

    $pagina = Livewire::test(ListProyectos::class)
        ->set('buscar', 'agenda')
        ->assertSeeHtml('tarjeta-proyecto')
        ->call('cambiarVista')
        ->assertDontSeeHtml('tarjeta-proyecto')
        ->assertSee(['Ver como galería', 'Agenda'])
        ->assertDontSee('Chat');

    $this->get('/admin/proyectos')->assertOk()->assertSee('Ver como galería');

    $pagina->call('cambiarVista')->assertSeeHtml('tarjeta-proyecto')->assertDontSee('Chat');
});

test('los proyectos se separan según cómo van', function () {
    $this->travelTo('2027-01-01 12:00');
    $crear = fn (string $nombre, string $estado, ?string $entrega = null) => Proyecto::create(['user_id' => $this->ana->id, 'nombre' => $nombre, 'estado' => $estado, 'fecha_fin' => $entrega]);
    $crear('Sin fecha', 'en_progreso');
    $crear('Lejano', 'en_progreso', '2027-02-20');
    $crear('Cercano', 'en_progreso', '2027-01-06')->roadmapItems()->create(['titulo' => 'Tarde', 'estado' => 'en_progreso', 'fecha_fin' => '2026-12-20']);
    $crear('Parado', 'pausado', '2027-01-06');
    $crear('Hecho', 'completado', '2026-11-24');
    $crear('Anulado', 'cancelado', '2026-12-01');

    foreach (['galeria', 'lista'] as $vista) {
        Livewire::test(ListProyectos::class)->set('vista', $vista)->assertSeeInOrder([
            'En marcha', 'Cercano', '1 tarea atrasada', 'Entrega en 5', 'Lejano', 'Entrega el 20 feb', 'Sin fecha',
            'Sin empezar o en pausa', 'Parado', 'En pausa',
            'Terminados y cancelados', 'Anulado', 'Cancelado', 'Hecho', 'Completado', 'Entrega: 24 nov',
        ]);
    }

    Livewire::test(ListProyectos::class)->set('buscar', 'parado')->assertDontSee(['En marcha', 'Terminados y cancelados']);
});

test('de cada apartado salen unos cuantos y se pueden pedir más', function () {
    foreach (range(1, 14) as $n) {
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Encargo {$n}", 'estado' => 'completado']);
    }

    $pagina = Livewire::test(ListProyectos::class)->assertSee('12 de 14');
    expect(proyectosDe($pagina))->toHaveCount(12)
        ->and(proyectosDe($pagina->call('verMas', 'cerrados')->assertDontSee('12 de 14')))->toHaveCount(14)
        // Al buscar otra cosa se empieza de nuevo.
        ->and(proyectosDe($pagina->set('buscar', 'encargo')))->toHaveCount(12);
});

test('la galería no consulta la base de datos por cada tarjeta', function () {
    $consultas = function (): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(ListProyectos::class);

        return count(DB::getQueryLog());
    };

    proyectoCompleto($this->ana, 'Uno');
    $consultas();
    $conUno = $consultas();
    foreach (range(1, 5) as $n) {
        proyectoCompleto($this->ana, "Otro $n");
    }

    expect($consultas())->toBeLessThanOrEqual($conUno + 2);
});

test('las iniciales de la portada se saltan las palabras de enlace', function (string $nombre, string $iniciales) {
    expect((new Proyecto(['nombre' => $nombre]))->iniciales())->toBe($iniciales);
})->with([['Agenda de citas', 'AC'], ['órdenes  del taller', 'ÓT'], ['Chat', 'C']]);

test('una dirección mal escrita no rompe la lista', function (string $filtros) {
    proyectoCompleto($this->ana, 'Agenda');

    $this->get("/admin/proyectos?{$filtros}")->assertOk();
})->with(['categoria=abc', 'categoria[0][x]=1', 'tecnologia[a][]=1', 'grupo[0]=zz', 'cuales=otros']);
