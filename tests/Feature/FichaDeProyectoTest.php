<?php

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\DocumentacionProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->luis = User::factory()->create(['name' => 'Luis']);
    $this->jefe = User::factory()->create()->syncRoles('admin');
});

test('un practicante crea su proyecto con el equipo en un solo paso', function () {
    $this->actingAs($this->ana);

    Livewire::test(CreateProyecto::class)
        ->assertFormFieldDoesNotExist('user_id')
        ->fillForm(['nombre' => 'Agenda', 'miembros' => [$this->luis->id]])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified('Proyecto creado')
        ->assertRedirect(ProyectoResource::getUrl('vista', ['record' => Proyecto::sole()]));

    $proyecto = Proyecto::sole();
    expect($proyecto->user_id)->toBe($this->ana->id)
        ->and($proyecto->miembros->modelKeys())->toBe([$this->luis->id])
        ->and($proyecto->isGrupal())->toBeTrue()
        ->and($proyecto->estado)->toBe(Estado::Pendiente)
        ->and($proyecto->backend_responsable_id)->toBe($this->ana->id);
});

test('el administrador dice quién es el responsable', function () {
    $this->actingAs($this->jefe);

    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda'])
        ->call('create')
        ->assertHasFormErrors(['user_id' => 'required'])
        // Si también se elige como miembro, no se cuenta dos veces.
        ->fillForm(['user_id' => $this->ana->id, 'miembros' => [$this->ana->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Proyecto::sole()->user_id)->toBe($this->ana->id)->and(Proyecto::sole()->isIndividual())->toBeTrue();
});

test('quien tiene la cuenta por aprobar no se puede elegir', function () {
    $nuevo = User::factory()->create();
    $nuevo->forceFill(['aprobado_at' => null])->save();
    $this->actingAs($this->jefe);

    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Agenda', 'user_id' => $nuevo->id])
        ->call('create')
        ->assertHasFormErrors(['user_id']);
});

test('un proyecto individual puede sumar compañeros después', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->assertFormFieldHidden('backend_responsable_id')
        ->fillForm(['miembros' => [$this->luis->id]])
        ->assertFormFieldVisible('backend_responsable_id')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->fresh()->isGrupal())->toBeTrue()->and($proyecto->participa($this->luis))->toBeTrue();
});

test('se puede editar un proyecto con un miembro que ya no tiene acceso', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $proyecto->miembros()->attach($this->luis);
    $this->luis->forceFill(['aprobado_at' => null])->save();
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->assertFormFieldExists('miembros', fn (Select $campo) => $campo->getOptionLabels() === [$this->luis->id => 'Luis'])
        ->fillForm(['nombre' => 'Agenda 2'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->refresh()->nombre)->toBe('Agenda 2')->and($proyecto->miembros->modelKeys())->toBe([$this->luis->id]);
});

test('se puede editar el proyecto que creó un administrador para sí', function () {
    $proyecto = Proyecto::create(['user_id' => $this->jefe->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->jefe);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->fillForm(['nombre' => 'Agenda 2'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($proyecto->refresh()->nombre)->toBe('Agenda 2')->and($proyecto->user_id)->toBe($this->jefe->id);
});

test('la ficha tiene cuatro apartados y solo enseña lo que hay', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda', 'backend_responsable_id' => $this->ana->id]);
    $proyecto->miembros()->attach($this->luis);
    $this->actingAs($this->luis);
    $ficha = fn (string $tab) => Livewire::withQueryParams(['tab' => $tab])->test(VistaProyecto::class, ['record' => $proyecto->id]);

    $ficha('resumen')->assertSeeInOrder(['Resumen', 'Ficha técnica', 'Documentación', 'Hoja de ruta'])
        ->assertDontSee(['Objetivo del proyecto', 'Sin imágenes', 'YouTube', 'Imágenes y video']);
    $ficha('tecnica')->assertSee('Todavía no hay datos de arquitectura')->assertDontSee(['Frontend', 'Backend', 'Despliegue']);

    $php = Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']);
    $proyecto->backendTecnologias()->attach($php, ['area' => 'backend']);
    // De la base de datos solo se sabe que la lleva otra persona, y eso ya es un dato.
    $proyecto->update(['database_responsable_id' => $this->luis->id, 'deploy_qa' => 'https://qa.example.com']);

    $ficha('tecnica')->assertSeeInOrder(['Backend', 'PHP', 'Ana', 'Base de datos', 'Luis', 'Despliegue', 'Pruebas (QA)'])
        ->assertDontSee(['Todavía no hay datos', 'Frontend', 'Infraestructura', 'Producción']);
});

test('quien puede editar ve qué falta y dónde se rellena', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);

    $this->actingAs($this->luis);
    Livewire::test(VistaProyecto::class, ['record' => $proyecto->id])->assertDontSee('Completa la ficha')
        ->set('tab', 'tecnica')->assertDontSee('Completar la ficha técnica');

    $this->actingAs($this->ana);
    $editar = fn (string $tab) => ProyectoResource::getUrl('edit', ['record' => $proyecto, 'tab' => $tab]);
    Livewire::test(VistaProyecto::class, ['record' => $proyecto->id])
        ->assertSeeInOrder(['Completa la ficha', 'Descripción', 'Objetivo', 'Repositorio', 'Tecnologías', 'Imágenes', 'README', 'Tareas'])
        ->assertSeeHtml([$editar('resumen'), $editar('tecnica'), $editar('multimedia')]);

    $proyecto->update(['descripcion' => 'Citas', 'objetivo' => '<p>Ordenar</p>', 'repositorio_url' => 'https://example.com/a']);
    $proyecto->tecnologias()->attach(Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']), ['area' => 'backend']);
    $proyecto->imagenes()->create(['ruta' => 'proyectos/imagenes/a.png', 'orden' => 0]);
    $proyecto->paginas()->create(['titulo' => 'README', 'es_readme' => true, 'contenido' => '# Agenda']);
    $proyecto->roadmapItems()->create(['titulo' => 'Empezar']);

    Livewire::test(VistaProyecto::class, ['record' => $proyecto->id])->assertDontSee('Completa la ficha');
});

test('la dirección guarda la pestaña, y editar abre esa misma', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->ana);
    $ficha = fn (string $tab) => ProyectoResource::getUrl('vista', ['record' => $proyecto, 'tab' => $tab]);

    $this->get($ficha('tecnica'))->assertOk()->assertSee('Completar la ficha técnica')
        ->assertSee(ProyectoResource::getUrl('edit', ['record' => $proyecto, 'tab' => 'tecnica']), false);
    $this->get($ficha('../../etc'))->assertOk()->assertSee('Completa la ficha');

    // Al volver de la documentación o de las tareas, se vuelve a su pestaña.
    Livewire::test(DocumentacionProyecto::class, ['record' => $proyecto->id])->assertSeeHtml($ficha('documentacion'));
    Livewire::test(RoadmapProyecto::class, ['record' => $proyecto->id])->assertSeeHtml($ficha('roadmap'));

    $formulario = Livewire::withQueryParams(['tab' => 'multimedia'])->test(EditProyecto::class, ['record' => $proyecto->id])->html();
    foreach (['resumen', 'tecnica', 'documentacion', 'multimedia'] as $clave) {
        expect($formulario)->toContain("data-tab-key=\"{$clave}\"");
    }
});

test('cada área guarda sus propias tecnologías', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $postgres = Tecnologia::create(['nombre' => 'PostgreSQL', 'slug' => 'postgresql']);
    $this->actingAs($this->ana);

    Livewire::test(EditProyecto::class, ['record' => $proyecto->id])
        ->fillForm(['database_tecnologias' => [$postgres->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_keys($proyecto->fresh()->areasConDatos()))->toBe(['Base de datos']);
});

test('el video se reconoce con cualquier dirección de YouTube', function (string $enlace, ?string $id) {
    expect((new Proyecto(['video_url' => $enlace]))->youtube_id)->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=abc-123', 'abc-123'],
    ['https://www.youtube.com/watch?list=x&v=abc123', 'abc123'],
    ['https://youtu.be/abc123?t=4', 'abc123'],
    ['https://youtube.com/shorts/abc123', 'abc123'],
    ['https://vimeo.com/123', null],
]);
