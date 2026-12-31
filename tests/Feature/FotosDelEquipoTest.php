<?php

use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Zoe Torres', 'avatar' => 'avatares/zoe.png']);
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->sumar = fn (string ...$nombres) => collect($nombres)
        ->each(fn (string $nombre) => $this->proyecto->miembros()->attach(User::factory()->create(['name' => $nombre])));
    $this->fotos = fn () => $this->blade('<x-fotos-equipo :proyecto="$proyecto" />', ['proyecto' => $this->proyecto->fresh()]);
    $this->actingAs($this->ana);
});

test('quien trabaja solo sale con su foto y su nombre', function () {
    ($this->fotos)()
        ->assertSee(route('archivos.ver', 'avatares/zoe.png'), false)
        ->assertSee('Zoe Torres')
        ->assertDontSee('(responsable)')
        ->assertDontSeeText(', con ');
});

test('el responsable va primero y los demás por orden alfabético', function () {
    ($this->sumar)('Marta Díaz', 'Luis Rojas', 'Beto Cruz');

    ($this->fotos)()
        ->assertSeeInOrder(['title="Zoe Torres (responsable)"', 'title="Beto Cruz"', 'title="Luis Rojas"', 'title="Marta Díaz"'], false)
        ->assertSeeText(', con Beto Cruz, Luis Rojas y Marta Díaz')
        ->assertDontSeeText('+');
});

test('si no caben todos, el último hueco dice cuántos faltan y quiénes son', function () {
    ($this->sumar)('Beto Cruz', 'Carla Vega', 'Luis Rojas', 'Marta Díaz');

    ($this->fotos)()
        ->assertSee('title="Luis Rojas y Marta Díaz"', false)
        ->assertDontSee('title="Luis Rojas"', false)
        ->assertSeeText('+2');
});

test('el equipo se ve en la galería, en la tabla y en la ficha', function () {
    ($this->sumar)('Luis Rojas');

    Livewire::test(ListProyectos::class)
        ->assertSeeHtml('title="Luis Rojas"')
        ->call('cambiarVista')
        ->assertSeeHtml('title="Luis Rojas"')
        ->searchTable('zoe')
        ->assertCanSeeTableRecords([$this->proyecto]);

    $this->get("/admin/proyectos/{$this->proyecto->id}/vista")->assertOk()->assertSee('title="Luis Rojas"', false);
});

test('la tabla no consulta la base de datos por cada equipo', function () {
    $lista = Livewire::test(ListProyectos::class)->call('cambiarVista');
    $consultas = function () use ($lista): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $lista->call('$refresh');

        return count(DB::getQueryLog());
    };

    ($this->sumar)('Luis Rojas');
    $conUno = $consultas();
    foreach (range(1, 5) as $n) {
        Proyecto::create(['user_id' => User::factory()->create()->id, 'nombre' => "Otro $n"])
            ->miembros()->attach(User::factory()->create());
    }
    Auth::user()->syncRoles('admin');

    expect($consultas())->toBeLessThanOrEqual($conUno + 2);
    $lista->assertCountTableRecords(6);
});
