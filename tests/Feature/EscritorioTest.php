<?php

use App\Filament\Pages\Dashboard;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->travelTo('2026-06-10 15:00:00');

    $this->jefe = User::factory()->create(['name' => 'Carla Vega'])->syncRoles('admin');
    $this->ana = User::factory()->create(['name' => 'Ana Torres']);
    $this->luis = User::factory()->create(['name' => 'Luis Rojas']);
    $this->proyecto = fn (string $nombre, array $datos = []) => Proyecto::create([
        'user_id' => $this->ana->id, 'nombre' => $nombre, 'estado' => 'en_progreso', ...$datos,
    ]);
    $this->tarea = fn (Proyecto $proyecto, array $datos = []) => RoadmapItem::create([
        'proyecto_id' => $proyecto->id, 'responsable_id' => $this->ana->id, 'titulo' => 'Diseño', ...$datos,
    ])->refresh();
});

test('al administrador le salen los atrasos y quien está libre', function () {
    $agenda = ($this->proyecto)('Agenda');
    $tarde = ($this->tarea)($agenda, ['fecha_fin' => '2026-06-08']);
    $antes = ($this->tarea)($agenda, ['fecha_fin' => '2026-06-01']);
    // En un proyecto de una sola persona las tareas son suyas: esta se quedó sin nadie después.
    $antes->update(['responsable_id' => null]);
    ($this->tarea)($agenda, ['fecha_fin' => '2026-06-20']);
    ($this->tarea)($agenda, ['fecha_fin' => '2026-06-01', 'estado' => 'completado', 'responsable_id' => $this->luis->id]);

    $pagina = Livewire::actingAs($this->jefe)->test(Dashboard::class)
        ->assertSee(['Hola, Carla', 'Miércoles, 10 de junio.', '2 tareas atrasadas', 'Luis no tiene tareas.'])
        ->assertSee(['venció hace 9 días', 'Sin asignar', 'venció hace 2 días'])
        ->assertSeeText('En la biblioteca hay 1 proyecto, 2 practicantes y 0 grupos.');
    expect(tareasDe($pagina))->toBe([$antes->id, $tarde->id]);

    $pagina->callAction(TestAction::make('darTarea')->arguments(['persona' => $this->luis->id]), [
        'titulo' => 'Pruebas', 'proyecto' => $agenda->id, 'prioridad' => 'media',
    ])
        ->assertHasNoFormErrors()
        ->assertDontSee('Luis no tiene tareas.')
        // Los gráficos cuentan otra vez.
        ->assertDispatched('tareas-cambiadas');
    expect($agenda->participa($this->luis))->toBeTrue();
});

test('sin nada pendiente, el Escritorio lo dice', function () {
    User::practicantes()->get()->each->delete();

    Livewire::actingAs($this->jefe)->test(Dashboard::class)
        ->assertSee(['Todo al día', 'Nadie va con retraso ni espera tu aprobación.', 'Ninguno abierto.'])
        ->assertDontSee(['Atrasadas', 'Sin tareas']);
});

test('con muchos atrasos salen cinco y un enlace a todos', function () {
    $agenda = ($this->proyecto)('Agenda');
    foreach (range(1, 7) as $dia) {
        ($this->tarea)($agenda, ['fecha_fin' => "2026-06-0{$dia}"]);
    }

    $pagina = Livewire::actingAs($this->jefe)->test(Dashboard::class)->assertSee(['7 tareas atrasadas', 'Ver las 7 atrasadas']);
    expect(tareasDe($pagina))->toHaveCount(5);

    $pagina = Livewire::actingAs($this->ana)->test(Dashboard::class)->assertSee('Ver tus 7 tareas abiertas');
    expect(array_unique(tareasDe($pagina)))->toHaveCount(5);
});

test('un practicante ve sus tareas y sus proyectos, no los de otros', function () {
    $agenda = ($this->proyecto)('Agenda');
    $chat = ($this->proyecto)('Chat', ['user_id' => $this->luis->id]);
    $suya = ($this->tarea)($agenda, ['titulo' => 'Mi tarea']);
    $ajena = ($this->tarea)($chat, ['titulo' => 'La de Luis', 'responsable_id' => $this->luis->id, 'fecha_fin' => '2026-06-01']);

    $pagina = Livewire::actingAs($this->ana)->test(Dashboard::class)
        ->assertSee(['Tienes 1 tarea abierta', 'Mi tarea', 'Mis proyectos', 'Agenda', '1 abierto.'])
        ->assertDontSee(['La de Luis', 'Chat', 'Próximas entregas', 'En la biblioteca hay', 'Darle una']);

    $pagina->call('mountAction', 'completar', ['tarea' => $ajena->id])->assertNotFound();
    expect($ajena->refresh()->estado->value)->toBe('pendiente');

    // Al completarla, el avance de su proyecto cambia a la vez.
    Livewire::test(Dashboard::class)
        ->assertSeeText('0 %')
        ->callAction(TestAction::make('completar')->arguments(['tarea' => $suya->id]))
        ->assertHasNoFormErrors()
        ->assertSee(['No tienes tareas abiertas', '100 %'])
        ->assertSeeText('Has terminado 1 tarea');
});

test('un practicante no puede aprobar cuentas ni dar tareas', function () {
    $nueva = User::factory()->pendiente()->create();

    Livewire::actingAs($this->ana)->test(Dashboard::class)
        ->assertActionHidden(TestAction::make('aprobar')->arguments(['persona' => $nueva->id]))
        ->assertActionHidden(TestAction::make('darTarea')->arguments(['persona' => $this->luis->id]))
        ->call('mountAction', 'aprobar', ['persona' => $nueva->id])
        ->call('callMountedAction');

    expect($nueva->refresh()->estaAprobado())->toBeFalse();
});

test('a quien acaba de llegar solo se le enseña por dónde empezar', function () {
    Livewire::actingAs($this->ana)->test(Dashboard::class)
        ->assertSee('Primeros pasos')
        ->assertDontSee(['No tienes tareas abiertas', 'Mis proyectos']);
});

test('el pie dice cuánto se ha terminado y a qué ritmo', function () {
    $datos = ['estado' => 'completado', 'fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-05', 'inicio_real' => '2026-06-01'];
    $agenda = ($this->proyecto)('Agenda');
    $pie = fn () => Livewire::actingAs($this->ana->fresh())->test(Dashboard::class);

    ($this->tarea)($agenda, [...$datos, 'fin_real' => '2026-06-04']);
    $pie()->assertSeeText('Has terminado 1 tarea, en 1 día menos de lo previsto.');

    ($this->tarea)($agenda, [...$datos, 'fin_real' => '2026-06-06']);
    $pie()->assertSeeText('Has terminado 2 tareas, justo en lo previsto.');

    ($this->tarea)($agenda, [...$datos, 'fin_real' => '2026-06-07']);
    $pie()->assertSeeText('Has terminado 3 tareas, en 2 días más de lo previsto.');
});

test('la situación de un proyecto dice lo más grave', function (array $datos, array $tareas, string $texto, ?string $detalle = null) {
    $proyecto = ($this->proyecto)('Agenda', $datos);
    foreach ($tareas as $tarea) {
        ($this->tarea)($proyecto, $tarea);
    }

    expect($proyecto->refresh()->situacion())->toMatchArray(['texto' => $texto, 'detalle' => $detalle]);
})->with([
    'atrasada y en pausa' => [['estado' => 'pausado'], [['fecha_fin' => '2026-06-01']], '1 atrasada', 'En pausa'],
    'atrasadas y por detrás' => [['fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-20'], [['fecha_fin' => '2026-06-01'], ['fecha_fin' => '2026-06-02']], '2 atrasadas', 'Va por detrás'],
    'vencido' => [['fecha_fin' => '2026-06-07'], [[]], 'Venció hace 3 días'],
    'en pausa' => [['estado' => 'pausado'], [[]], 'En pausa'],
    'empieza luego' => [['estado' => 'pendiente', 'fecha_inicio' => '2026-06-15'], [], 'Empieza el 15 jun'],
    'sin empezar' => [['estado' => 'pendiente'], [[]], 'Sin empezar'],
    'sin tareas' => [[], [], 'Sin tareas'],
    'por detrás' => [['fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-20'], [['estado' => 'en_progreso', 'progreso' => 30]], 'Va por detrás'],
    'a tiempo, por poco' => [['fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-20'], [['estado' => 'en_progreso', 'progreso' => 40]], 'Va a tiempo'],
    'sin plazo' => [[], [[]], 'En progreso'],
]);

test('los proyectos salen de peor a mejor y los cerrados no salen', function () {
    $plazo = ['fecha_inicio' => '2026-06-01', 'fecha_fin' => '2026-06-20'];
    ($this->proyecto)('Terminado', ['estado' => 'completado']);
    ($this->proyecto)('Futuro', ['estado' => 'pendiente', 'fecha_inicio' => '2026-07-01']);
    ($this->tarea)(($this->proyecto)('Puntual', $plazo), ['estado' => 'en_progreso', 'progreso' => 60]);
    ($this->tarea)(($this->proyecto)('Lento', $plazo), ['estado' => 'en_progreso', 'progreso' => 10]);
    ($this->tarea)(($this->proyecto)('Tardío'), ['fecha_fin' => '2026-06-01']);

    $this->actingAs($this->jefe);
    Livewire::test(Dashboard::class)
        ->assertSeeInOrder(['Proyectos en marcha', 'Lento va por detrás de su plazo.', 'Tardío', 'Lento', 'Puntual', 'Futuro', 'Empieza el 1 jul'])
        ->assertDontSee('Terminado');
});

test('el Escritorio no consulta la base de datos por cada fila', function () {
    $this->actingAs($this->jefe);
    $grupo = Grupo::create(['nombre' => 'Web']);
    $llenar = function () use ($grupo): void {
        $persona = User::factory()->create(['grupo_id' => $grupo->id]);
        User::factory()->create(['grupo_id' => $grupo->id]);
        User::factory()->pendiente()->create();
        $proyecto = ($this->proyecto)('Uno', ['user_id' => $persona->id]);
        $proyecto->miembros()->attach($this->ana);
        ($this->tarea)($proyecto, ['responsable_id' => $persona->id, 'fecha_fin' => '2026-06-01']);
    };
    $contar = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(Dashboard::class);

        return count(DB::getQueryLog());
    };
    $llenar();
    $contar();
    $una = $contar();

    foreach (range(1, 3) as $n) {
        $llenar();
    }
    expect($contar())->toBe($una);
});
