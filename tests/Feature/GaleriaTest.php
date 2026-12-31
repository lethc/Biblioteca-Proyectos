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
        'fecha_fin' => '2027-01-04',
    ]);
    $proyecto->miembros()->attach(User::factory()->count(2)->create());
    $proyecto->tecnologias()->attach(Tecnologia::firstOrCreate(['nombre' => 'Laravel'], ['slug' => 'laravel']), ['area' => 'backend']);
    $proyecto->roadmapItems()->createMany([['titulo' => 'Una', 'progreso' => 50], ['titulo' => 'Dos', 'progreso' => 100]]);

    return $proyecto;
}

test('los proyectos se ven como tarjetas con lo principal', function () {
    $conImagen = proyectoCompleto($this->ana, 'Control de inventario');
    ProyectoImagen::create(['proyecto_id' => $conImagen->id, 'ruta' => 'proyectos/imagenes/b.png', 'orden' => 2]);
    ProyectoImagen::create(['proyecto_id' => $conImagen->id, 'ruta' => 'proyectos/imagenes/a.png', 'orden' => 1]);
    proyectoCompleto($this->ana, 'Agenda de citas');

    $this->get('/admin/proyectos')
        ->assertOk()
        ->assertSee(['Control de inventario', 'Cliente', 'Laravel', '75 %', 'Entrega 04/01/27', 'Ver como tabla'])
        ->assertSeeTextInOrder(['Responsable: Ana Torres', ', con '])
        ->assertSee(route('archivos.ver', 'proyectos/imagenes/a.png'), false)
        ->assertDontSee(route('archivos.ver', 'proyectos/imagenes/b.png'), false)
        ->assertSeeText('AC');
});

test('se cambia a la tabla y se recuerda, sin perder la búsqueda', function () {
    $agenda = proyectoCompleto($this->ana, 'Agenda');
    $chat = proyectoCompleto($this->ana, 'Chat');

    $lista = Livewire::test(ListProyectos::class)
        ->searchTable('agenda')
        ->assertCanSeeTableRecords([$agenda])
        ->assertCanNotSeeTableRecords([$chat])
        ->assertSeeHtml('tarjeta-proyecto')
        ->call('cambiarVista')
        ->assertDontSeeHtml('tarjeta-proyecto')
        ->assertSee('Ver como galería')
        ->assertCanSeeTableRecords([$agenda])
        ->assertCanNotSeeTableRecords([$chat]);

    $this->get('/admin/proyectos')->assertOk()->assertSee('Ver como galería');

    $lista->call('cambiarVista')->assertSeeHtml('tarjeta-proyecto')->assertCanNotSeeTableRecords([$chat]);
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
