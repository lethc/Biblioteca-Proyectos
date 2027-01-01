<?php

use App\Enums\Estado;
use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $web = Grupo::create(['nombre' => 'Web']);
    $datos = Grupo::create(['nombre' => 'Datos']);
    $this->ana = User::factory()->create(['name' => 'Ana Torres', 'grupo_id' => $web->id]);
    $this->luis = User::factory()->create(['name' => 'Luis Rojas', 'grupo_id' => $web->id]);
    $this->ivan = User::factory()->create(['name' => 'Iván Paredes', 'grupo_id' => $datos->id]);
    $this->elena = User::factory()->create(['name' => 'Elena Quispe', 'grupo_id' => $datos->id]);
    $this->inventario = Proyecto::create(['user_id' => $this->luis->id, 'nombre' => 'Inventario', 'estado' => Estado::EnProgreso]);
    $this->inventario->miembros()->attach([$this->ana->id, $this->ivan->id]);
    $this->actingAs($this->ana);
});

test('salen los del grupo y, aparte, la gente de mis proyectos', function () {
    Livewire::test(ListPracticantes::class)
        ->assertSeeInOrder(['Tu grupo: Web', 'Luis Rojas', 'También trabajas con', 'Iván Paredes', 'De Datos.', 'Inventario'])
        ->assertDontSee(['Ana Torres', 'Elena Quispe']);

    $this->get(PracticanteResource::getUrl('view', ['record' => $this->ivan]))->assertOk();
    $this->get(PracticanteResource::getUrl('view', ['record' => $this->elena]))->assertNotFound();
});

test('se ve en las dos direcciones: el responsable y el miembro', function () {
    $this->actingAs($this->ivan);

    Livewire::test(ListPracticantes::class)
        ->assertSeeInOrder(['Tu grupo: Datos', 'Elena Quispe', 'También trabajas con', 'Ana Torres', 'Luis Rojas']);
});

test('al cerrar el proyecto se dejan de ver los datos de quien no es del grupo', function (Estado $estado) {
    $this->inventario->update(['estado' => $estado]);

    Livewire::test(ListPracticantes::class)->assertSee('Luis Rojas')->assertDontSee([$this->ivan->name, $this->ivan->email]);
    expect($this->ana->can('view', $this->ivan))->toBeFalse();
    $this->get(PracticanteResource::getUrl('view', ['record' => $this->ivan]))->assertNotFound();
})->with([Estado::Completado, Estado::Cancelado]);

test('quien pierde el acceso deja de salir', function () {
    $this->ivan->forceFill(['aprobado_at' => null])->save();

    Livewire::test(ListPracticantes::class)->assertDontSee('Iván Paredes');
});

test('dice en qué está cada uno, o lo que le toca', function () {
    $this->inventario->roadmapItems()->createMany([
        ['titulo' => 'Entradas', 'estado' => Estado::EnProgreso, 'responsable_id' => $this->luis->id],
        ['titulo' => 'Informes', 'estado' => Estado::Pendiente, 'responsable_id' => $this->luis->id],
        ['titulo' => 'Importar', 'estado' => Estado::Pendiente, 'responsable_id' => $this->ivan->id, 'fecha_fin' => '2030-01-02'],
        ['titulo' => 'Exportar', 'estado' => Estado::Pendiente, 'responsable_id' => $this->ivan->id],
        ['titulo' => 'Antigua', 'estado' => Estado::Completado, 'responsable_id' => $this->ivan->id],
    ]);

    Livewire::test(ListPracticantes::class)
        ->assertSeeInOrder(['Luis Rojas', 'Ahora', 'Entradas', 'Iván Paredes', 'Le toca', 'Importar'])
        ->assertDontSee(['Informes', 'Exportar', 'Antigua']);
});

test('la tarea se abre sin salir de la pantalla', function () {
    $tarea = $this->inventario->roadmapItems()->create(['titulo' => 'Entradas', 'estado' => Estado::EnProgreso, 'responsable_id' => $this->ivan->id]);

    Livewire::test(ListPracticantes::class)
        ->mountAction('verTarea', ['tarea' => $tarea->id])
        ->assertActionMounted('verTarea')
        ->assertHasNoErrors();
});

test('enseña la biografía en limpio, lo que sabe y cómo escribirle', function () {
    $texto = fn (string $texto, array $marcas = []) => ['type' => 'text', 'text' => $texto, 'marks' => $marcas];
    $bio = json_encode(['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [$texto('Hace '), $texto('servidores', [['type' => 'bold']]), $texto(' & más.')]],
        ['type' => 'paragraph', 'content' => [$texto('Vive en Lima.')]],
    ]]);
    $this->luis->update(['bio' => $bio, 'telefono' => '+51 000 000 001']);
    $this->luis->tecnologias()->attach(Tecnologia::create(['nombre' => 'MySQL', 'slug' => 'mysql']));

    Livewire::test(ListPracticantes::class)
        ->assertSee(['Hace servidores & más. Vive en Lima.', 'MySQL'])
        ->assertSeeHtml(['mailto:'.$this->luis->email, 'https://wa.me/51000000001'])
        // Iván no ha puesto su número: no hay un botón que no lleve a nada.
        ->assertDontSeeHtml('https://wa.me/"');
});

test('sin grupo se ve igualmente a la gente de los proyectos', function () {
    $this->ana->update(['grupo_id' => null]);

    Livewire::test(ListPracticantes::class)
        ->assertSeeInOrder(['Trabajas con', 'Iván Paredes', 'Luis Rojas', 'Todavía no perteneces a un grupo'])
        ->assertDontSee('Tu grupo');
});
