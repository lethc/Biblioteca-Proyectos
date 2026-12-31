<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Proyectos\Pages\DocumentacionProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->ana = User::factory()->create());
});

test('el menú se pliega y el buscador dice su atajo', function (string $sistema, string $atajo) {
    $this->get(Dashboard::getUrl(), ['User-Agent' => $sistema])
        ->assertOk()
        ->assertSee(['fi-body-has-sidebar-collapsible-on-desktop', 'x-mousetrap.global.mod-k'], false)
        ->assertSee($atajo);
})->with([['Windows NT 10.0', 'CTRL+K'], ['Macintosh; Intel Mac OS X', '⌘+K']]);

test('en el editor de la documentación Ctrl+K sigue poniendo enlaces', function () {
    $proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $proyecto->paginas()->create(['titulo' => 'Guía', 'contenido' => 'x']);

    Livewire::test(DocumentacionProyecto::class, ['record' => $proyecto->id])
        ->mountAction('editar')
        ->assertMountedActionModalSeeHtml('x-on:keydown.ctrl.k.stop');
});
