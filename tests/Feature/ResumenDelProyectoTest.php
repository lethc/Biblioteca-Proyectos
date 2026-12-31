<?php

use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Models\Proyecto;
use App\Models\User;
use App\Support\Fecha;
use App\Support\LineaDeTiempo;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo(Carbon::parse('2026-12-31 12:00', 'America/Lima'));

    $this->ana = User::factory()->create(['name' => 'Ana Torres']);
    $this->actingAs($this->ana);
    $this->proyecto = Proyecto::create([
        'user_id' => $this->ana->id,
        'nombre' => 'Agenda',
        'estado' => 'en_progreso',
        'fecha_inicio' => '2026-12-01',
        'fecha_fin' => '2027-01-21',
    ]);
    $this->tarea = fn (string $titulo, array $datos = []) => $this->proyecto->roadmapItems()->create([
        'titulo' => $titulo, 'responsable_id' => $this->ana->id, ...$datos,
    ]);
    $this->ficha = fn (string $tab = 'resumen') => Livewire::withQueryParams(['tab' => $tab])
        ->test(VistaProyecto::class, ['record' => $this->proyecto->id]);
});

test('el resumen dice cómo va el proyecto y qué vence antes', function () {
    ($this->tarea)('Diseño', ['estado' => 'completado']);
    ($this->tarea)('Pruebas', ['fecha_fin' => '2027-01-14']);
    ($this->tarea)('Búsqueda', ['estado' => 'en_progreso', 'progreso' => 50, 'fecha_fin' => '2027-01-03']);

    ($this->ficha)()
        ->assertSeeInOrder(['Avance', '50 %', '1 de 3 tareas completadas'])
        ->assertSeeInOrder(['Entrega', '21 de enero', 'Quedan 21 días'])
        ->assertSeeInOrder(['Lo próximo que vence', 'Búsqueda', 'Ana Torres, el 3 de enero'])
        ->assertSeeInOrder(['Tareas abiertas', 'Ver las 3 tareas', 'Búsqueda', 'Vence el 3 ene', 'Pruebas', 'Vence el 14 ene'])
        ->assertDontSee('Diseño');
});

test('lo atrasado se dice con su nombre', function () {
    ($this->tarea)('Búsqueda', ['fecha_fin' => '2026-12-20']);
    $this->proyecto->update(['fecha_fin' => '2026-12-28']);

    ($this->ficha)()->assertSee(['Lo más atrasado', 'Venció el 20 dic', 'Venció hace 3 días'])
        ->assertDontSee('Lo próximo que vence');
});

test('un proyecto sin tareas ni fechas no enseña cifras vacías', function () {
    $this->proyecto->update(['fecha_inicio' => null, 'fecha_fin' => null]);

    ($this->ficha)()->assertDontSee(['Avance', 'Entrega', 'Tareas abiertas'])->assertSee('Ana Torres');
    ($this->ficha)('roadmap')->assertSee('Este proyecto todavía no tiene tareas');
});

test('con más de cinco tareas abiertas se dice cuántas faltan', function () {
    foreach (range(1, 7) as $n) {
        ($this->tarea)("Tarea {$n}");
    }

    ($this->ficha)()->assertSee(['Tarea 5', 'Y 2 más', 'Sin fecha'])->assertDontSee('Tarea 6');
});

test('un proyecto terminado no cuenta los días que faltan', function () {
    ($this->tarea)('Diseño', ['estado' => 'completado']);
    $this->proyecto->update(['estado' => 'completado']);

    ($this->ficha)()->assertSee(['21 de enero', 'No queda ninguna'])->assertDontSee('Quedan');
    ($this->ficha)('roadmap')->assertSee('100 % hecho')->assertDontSee('del plazo');
});

test('la hoja de ruta compara lo previsto con lo real', function () {
    ($this->tarea)('Registro', [
        'estado' => 'completado', 'fecha_inicio' => '2026-12-11', 'fecha_fin' => '2026-12-20',
        'inicio_real' => '2026-12-11', 'fin_real' => '2026-12-23',
    ]);
    ($this->tarea)('Pruebas', ['fecha_inicio' => '2027-01-08', 'fecha_fin' => '2027-01-14']);

    ($this->ficha)('roadmap')
        ->assertSee(['50 % hecho con el 59 % del plazo', 'Entrega el 21 de enero. Quedan 21 días.', 'Más de lo previsto'])
        ->assertSeeInOrder(['Registro', 'Previsto: del 11 dic al 20 dic. Real: del 11 dic al 23 dic.', '13 días', 'de 10 previstos'])
        ->assertSeeInOrder(['Pruebas', 'Pendiente', '0 %', 'vence el 14 ene']);
});

test('las barras se colocan por días, contando el primero y el último', function () {
    $this->proyecto->update(['fecha_fin' => '2027-01-09']);
    ($this->tarea)('Primera', ['fecha_inicio' => '2026-12-31', 'fecha_fin' => '2027-01-04', 'estado' => 'en_progreso']);
    ($this->tarea)('Segunda', ['fecha_inicio' => '2027-01-05', 'fecha_fin' => '2027-01-05']);

    $linea = new LineaDeTiempo($this->proyecto);
    [$primera, $segunda] = $linea->filas();

    // Diez días: del 31 de diciembre al 9 de enero.
    expect($primera['previsto'])->toBe([0.0, 50.0])
        ->and($primera['real'])->toBe([0.0, 10.0])
        ->and($primera['tardo'])->toBeFalse()
        ->and($segunda['previsto'])->toBe([50.0, 10.0])
        ->and($segunda['real'])->toBeNull()
        ->and($linea->hoy())->toBe(5.0)
        ->and(array_column($linea->marcas(), 'texto'))->toBe(['31 dic', '7 ene']);
});

test('la barra de una tarea en pausa se detiene el día en que se pausó', function () {
    $this->travelTo(Carbon::parse('2026-12-11 12:00', 'America/Lima'));
    $tarea = ($this->tarea)('Medir', ['estado' => 'en_progreso', 'fecha_inicio' => '2026-12-11', 'fecha_fin' => '2026-12-31']);
    $this->travelTo(Carbon::parse('2026-12-15 12:00', 'America/Lima'));
    $tarea->update(['estado' => 'pausado']);
    $this->travelTo(Carbon::parse('2026-12-31 12:00', 'America/Lima'));

    $fila = (new LineaDeTiempo($this->proyecto))->filas()->sole();

    expect($fila['detalle'])->toEndWith('Real: del 11 dic al 15 dic, en pausa.')
        ->and($fila['real'][1])->toBeLessThan($fila['previsto'][1]);
});

test('la línea de tiempo admite tareas a medio rellenar', function () {
    ($this->tarea)('Sin nada');
    expect((new LineaDeTiempo($this->proyecto))->tieneFechas())->toBeFalse();
    ($this->ficha)('roadmap')->assertSee(['Las tareas todavía no tienen fechas', 'Sin nada', 'sin fecha']);

    ($this->tarea)('Solo entrega', ['fecha_fin' => '2027-02-10']);
    ($this->tarea)('Cancelada', ['fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-05', 'estado' => 'cancelado']);
    ($this->tarea)('Larga', ['fecha_inicio' => '2024-01-01', 'fecha_fin' => '2028-01-01']);

    ($this->ficha)('roadmap')->assertOk()->assertSee(['Solo entrega', 'Cancelada', 'ene 2024']);
    expect(count((new LineaDeTiempo($this->proyecto))->marcas()))->toBeLessThanOrEqual(8);
});

test('la hoja de ruta no consulta la base de datos por cada tarea', function () {
    $contar = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ($this->ficha)('roadmap');

        return count(DB::getQueryLog());
    };
    $datos = ['estado' => 'en_progreso', 'fecha_inicio' => '2026-12-20', 'fecha_fin' => '2027-01-10'];
    ($this->tarea)('Una', $datos);
    // La primera visita carga además los permisos.
    $contar();
    $una = $contar();
    foreach (range(1, 6) as $n) {
        ($this->tarea)("Otra {$n}", $datos);
    }

    expect($contar())->toBe($una);
});

test('las fechas lejanas llevan el año', function () {
    expect(Fecha::corta(Carbon::parse('2027-01-03')))->toBe('3 ene')
        ->and(Fecha::corta(Carbon::parse('2028-01-03')))->toBe('3 ene 2028')
        ->and(Fecha::larga(Carbon::parse('2025-03-03')))->toBe('3 de marzo de 2025');
});
