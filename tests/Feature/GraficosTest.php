<?php

use App\Enums\Plazo;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Widgets\ProximasEntregas;
use App\Filament\Widgets\ProyectosPorCategoria;
use App\Filament\Widgets\TareasPorEstado;
use App\Models\Categoria;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    // Miércoles; la semana acaba el domingo 7.
    $this->travelTo('2026-06-03 15:00:00');

    $this->jefe = tap(User::factory()->create())->syncRoles('admin');
    $this->ana = User::factory()->create();
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Biblioteca']);
    $this->tarea = fn (?string $entrega, string $estado = 'pendiente') => RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $this->ana->id,
        'titulo' => "Para el {$entrega}",
        'fecha_fin' => $entrega,
        'estado' => $estado,
    ]);
    $this->actingAs($this->jefe);
});

/** Las barras de un gráfico, como nombre => total. */
function totales(string $grafico): array
{
    return array_column(Livewire::test($grafico)->viewData('barras'), 'total', 'nombre');
}

/** Los filtros que lleva el enlace de una barra. */
function filtrosDe(string $grafico, string $nombre): array
{
    $enlace = array_column(Livewire::test($grafico)->viewData('barras'), 'enlace', 'nombre')[$nombre];
    parse_str(parse_url($enlace, PHP_URL_QUERY), $consulta);

    return $consulta;
}

test('las entregas abiertas se reparten por semanas, cada una en su sitio', function () {
    foreach ([
        '2026-06-02', '2026-06-03', '2026-06-07', '2026-06-08', '2026-06-14', '2026-06-15',
        '2026-06-22', '2026-06-28', '2026-06-29', null,
    ] as $entrega) {
        ($this->tarea)($entrega);
    }
    ($this->tarea)('2026-06-02', 'completado');
    ($this->tarea)('2026-06-10', 'cancelado');

    expect(totales(ProximasEntregas::class))->toBe([
        'Atrasadas' => 1,
        'Esta semana' => 2,
        '8–14 jun' => 2,
        '15–21 jun' => 1,
        '22–28 jun' => 2,
        'Más adelante' => 1,
        'Sin fecha' => 1,
    ]);
});

test('la semana cuenta desde el día de Lima, también a caballo entre dos meses', function () {
    // En Lima todavía es domingo 21.
    $this->travelTo('2026-06-22 03:00:00');
    ($this->tarea)('2026-06-21');

    expect(totales(ProximasEntregas::class))->toMatchArray(['Atrasadas' => 0, 'Esta semana' => 1])
        ->and(Plazo::Semana2->getLabel())->toBe('29 jun – 5 jul');
});

test('cada barra de las entregas abre justo sus tareas', function () {
    $tarde = ($this->tarea)('2026-06-01');
    $semana = ($this->tarea)('2026-06-10');
    $cerrada = ($this->tarea)('2026-06-10', 'completado');
    $sinFecha = ($this->tarea)(null);

    foreach (['Atrasadas' => $tarde, '8–14 jun' => $semana, 'Sin fecha' => $sinFecha] as $nombre => $tarea) {
        Livewire::withQueryParams(filtrosDe(ProximasEntregas::class, $nombre))
            ->test(Seguimiento::class)
            ->assertCanSeeTableRecords([$tarea])
            ->assertCountTableRecords(1);
    }

    Livewire::withQueryParams([])->test(Seguimiento::class)
        ->assertCanSeeTableRecords([$tarde, $semana, $sinFecha])
        ->assertCanNotSeeTableRecords([$cerrada]);
});

test('las tareas se cuentan por estado y la barra abre las de ese estado', function () {
    ($this->tarea)(null);
    $hecha = ($this->tarea)(null, 'completado');

    expect(totales(TareasPorEstado::class))->toBe([
        'Pendiente' => 1, 'En progreso' => 0, 'Pausado' => 0, 'Completado' => 1, 'Cancelado' => 0,
    ]);

    Livewire::withQueryParams(filtrosDe(TareasPorEstado::class, 'Completado'))
        ->test(Seguimiento::class)
        ->assertCanSeeTableRecords([$hecha])
        ->assertCountTableRecords(1);
});

test('los proyectos se cuentan por categoría, con los que no tienen al final', function () {
    $cliente = Categoria::firstOrCreate(['nombre' => 'Cliente'], ['color' => '#00D084']);
    $practicas = Categoria::firstOrCreate(['nombre' => 'Prácticas'], ['color' => '#0EA5E9']);
    Categoria::create(['nombre' => 'Vacía', 'color' => '#EAB308']);
    $uno = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Uno', 'categoria_id' => $practicas->id]);
    $dos = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Dos', 'categoria_id' => $practicas->id]);
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Tres', 'categoria_id' => $cliente->id]);

    expect(totales(ProyectosPorCategoria::class))->toBe(['Prácticas' => 2, 'Cliente' => 1, 'Sin categoría' => 1]);

    foreach (['Prácticas' => [$uno, $dos], 'Sin categoría' => [$this->proyecto]] as $nombre => $proyectos) {
        Livewire::withQueryParams(filtrosDe(ProyectosPorCategoria::class, $nombre))
            ->test(ListProyectos::class)
            ->assertCanSeeTableRecords($proyectos)
            ->assertCountTableRecords(count($proyectos));
    }
});

test('los gráficos son del administrador y sin datos lo dicen', function () {
    $this->get(Dashboard::getUrl())->assertOk();
    Livewire::test(TareasPorEstado::class)->assertSee('Todavía no hay nada que contar');

    $this->actingAs($this->ana)->get(Dashboard::getUrl())->assertOk();
    foreach ([ProximasEntregas::class, TareasPorEstado::class, ProyectosPorCategoria::class] as $grafico) {
        expect($grafico::canView())->toBeFalse();
    }
});
