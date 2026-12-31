<?php

use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->proyecto = Proyecto::create(['user_id' => auth()->id(), 'nombre' => 'Agenda']);
    $this->vista = ProyectoResource::getUrl('vista', ['record' => $this->proyecto]);
    $this->lista = ProyectoResource::getUrl('index');
});

/** Adónde lleva el botón, tal como sale en la página. */
function destinoDeVolver(string $html): ?string
{
    preg_match_all('/<a\s([^>]*)>((?:(?!<\/a>).)*)<\/a>/s', $html, $enlaces, PREG_SET_ORDER);

    foreach ($enlaces as [, $atributos, $texto]) {
        if (trim(strip_tags($texto)) === 'Volver' && preg_match('/href="([^"]*)"/', $atributos, $href)) {
            return html_entity_decode($href[1]);
        }
    }

    return null;
}

test('volver conserva la página de origen después de cambiar de pestaña', function () {
    $origen = $this->lista.'?search=agenda';

    $pagina = Livewire::withHeaders(['Referer' => $origen])->test(VistaProyecto::class, ['record' => $this->proyecto->id]);
    expect(destinoDeVolver($pagina->html()))->toBe($origen);

    // Al pulsar una pestaña, el navegador da como página anterior el propio proyecto.
    request()->headers->set('Referer', $this->vista);
    $pagina->set('tab', 'tecnica')->set('tab', 'documentacion');
    expect(destinoDeVolver($pagina->html()))->toBe($origen);
});

test('volver sale a la lista si la página anterior no sirve', function (string $anterior) {
    $anterior = str_replace(['{vista}', '{lista}'], [$this->vista, $this->lista], $anterior);

    expect(destinoDeVolver($this->get($this->vista, ['Referer' => $anterior])->content()))->toBe($this->lista);
})->with([
    'el mismo proyecto' => '{vista}',
    'otra de sus pestañas' => '{vista}?tab=tecnica',
    'su documentación' => '{lista}/1/documentacion',
    'su formulario' => '{lista}/1/edit',
    'el formulario de crear' => '{lista}/create',
    'la entrada' => 'http://localhost/admin/login',
    'otro sitio' => 'https://example.com/admin/proyectos',
]);

test('volver lleva a la página del panel desde la que se abrió', function (string $ruta) {
    expect(destinoDeVolver($this->get($this->vista, ['Referer' => url($ruta)])->content()))->toBe(url($ruta));
})->with(['/admin', '/admin/practicantes', '/admin/proyectos?search=agenda']);
