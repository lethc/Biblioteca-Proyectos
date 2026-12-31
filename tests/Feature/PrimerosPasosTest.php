<?php

use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Widgets\PrimerosPasos;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Database\Seeders\DatosDePruebaSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->actingAs($this->ana);
});

test('quien acaba de llegar ve qué hacer primero, y desaparece al terminar', function () {
    Livewire::test(PrimerosPasos::class)
        ->assertSeeInOrder(['0 de 3 hechos', 'Completa tu perfil', 'biografía, objetivos y tecnologías', 'Crea tu primer proyecto', 'Planifica una tarea'])
        ->assertSee('Todavía no tienes grupo')
        ->assertSeeHtml([MiPerfil::getUrl(), ProyectoResource::getUrl('create')])
        ->assertDontSee('Abrir la hoja de ruta');

    $this->ana->update([
        'grupo_id' => Grupo::create(['nombre' => 'Web'])->id,
        'bio' => DatosDePruebaSeeder::textoDelEditor('<p>Estudio software.</p>'),
        'objetivos' => [['texto' => 'Aprender Docker', 'cumplido' => false]],
    ]);
    $this->ana->tecnologias()->attach(Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']));
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);

    Livewire::test(PrimerosPasos::class)
        ->assertSee('2 de 3 hechos')
        ->assertDontSee(['Te falta', 'Todavía no tienes grupo'])
        ->assertSeeHtml(ProyectoResource::getUrl('roadmap', ['record' => $proyecto]));

    $proyecto->roadmapItems()->create(['titulo' => 'Empezar', 'responsable_id' => $this->ana->id]);
    expect(PrimerosPasos::canView())->toBeFalse();
    $this->get('/admin')->assertOk()->assertDontSee('Primeros pasos');
});

test('un miembro no tiene que crear un proyecto, y el administrador no ve la guía', function () {
    $luis = User::factory()->create();
    Proyecto::create(['user_id' => $luis->id, 'nombre' => 'Agenda'])->miembros()->attach($this->ana);
    Livewire::test(PrimerosPasos::class)->assertSee('1 de 3 hechos')->assertDontSeeHtml(ProyectoResource::getUrl('create'));

    $this->actingAs(User::factory()->create()->syncRoles('admin'));
    expect(PrimerosPasos::canView())->toBeFalse();
});

test('lo que falta del perfil coincide con su porcentaje', function () {
    // Un texto que se borró en el editor se guarda como un documento vacío, no como nada.
    $this->ana->update(['bio' => DatosDePruebaSeeder::textoDelEditor('<p></p>'), 'telefono' => '+51900000000']);

    expect($this->ana->porcentajePerfil())->toBe(10)
        ->and($this->ana->camposPerfilPendientes())->toBe(['Biografía', 'Experiencia', 'Objetivos', 'Tecnologías', 'GitHub', 'Un proyecto']);
    Livewire::test(MiPerfil::class)->assertSee('Al 10 %. Falta: biografía, experiencia, objetivos, tecnologías, GitHub y un proyecto.');
});

test('la lista de proyectos vacía dice por dónde empezar', function () {
    Proyecto::create(['user_id' => User::factory()->create()->id, 'nombre' => 'Ajeno']);

    $this->get('/admin/proyectos')->assertSee('Todavía no participas en ningún proyecto');
});
