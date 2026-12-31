<?php

use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Pagina;
use App\Models\PaginaVersion;
use App\Models\Proyecto;
use App\Models\ProyectoTecnologiaArea;
use App\Models\Tecnologia;
use App\Models\User;
use App\Support\Markdown;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->luis = User::factory()->create(['name' => 'Luis']);
    $this->ajena = User::factory()->create(['name' => 'Marta']);
    $this->proyecto = Proyecto::create([
        'user_id' => $this->ana->id,
        'nombre' => 'Biblioteca',
        'descripcion' => 'Préstamos de libros',
        'objetivo' => '<p>Ordenar los <strong>préstamos</strong> &amp; avisos</p>',
    ]);
    $this->proyecto->miembros()->attach($this->luis);

    $this->pagina = fn (string $titulo, string $contenido = 'Texto') => $this->proyecto->paginas()->create(compact('titulo', 'contenido'));
    $this->abrir = fn (array $consulta = []) => Livewire::withQueryParams(['tab' => 'documentacion', ...$consulta])
        ->test(VistaProyecto::class, ['record' => $this->proyecto->id]);
    $this->orden = fn () => $this->proyecto->paginas()->pluck('titulo')->all();
});

test('el README empieza con los datos del proyecto', function () {
    $laravel = Tecnologia::create(['nombre' => 'Laravel', 'slug' => 'laravel']);
    foreach (['frontend', 'backend'] as $area) {
        ProyectoTecnologiaArea::create(['proyecto_id' => $this->proyecto->id, 'tecnologia_id' => $laravel->id, 'area' => $area]);
    }
    $plantilla = $this->proyecto->plantillaReadme();

    expect($plantilla)->toContain('# Biblioteca')
        ->toContain('Préstamos de libros')
        ->toContain('Ordenar los préstamos & avisos')
        ->toContain("- Ana\n- Luis")
        ->and(substr_count($plantilla, '- Laravel'))->toBe(1);

    $this->actingAs($this->ana);
    ($this->abrir)()
        ->assertSee('todavía no tiene README')
        ->mountAction('editarPagina')
        ->assertActionDataSet(['contenido' => $plantilla])
        ->setActionData(['contenido' => '# Hola equipo'])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertSeeHtml('<h1>Hola equipo</h1>');

    expect($this->proyecto->readme()->sole()->contenido)->toBe('# Hola equipo');
});

test('todos leen la documentación y solo el equipo la cambia', function () {
    $pagina = ($this->pagina)('Instalación');
    $url = ProyectoResource::getUrl('vista', ['record' => $this->proyecto, 'tab' => 'documentacion', 'pagina' => $pagina->id]);

    $this->actingAs($this->ajena)->get($url)->assertOk()->assertSee('Instalación');
    $lectora = ($this->abrir)(['pagina' => $pagina->id]);
    foreach (['nuevaPagina', 'editarPagina', 'eliminar', 'subir', 'bajar', 'recuperar'] as $accion) {
        $lectora->assertActionHidden($accion);
    }
    $lectora->assertSee('Historial')->assertDontSee('Editar')->assertDontSee('Eliminar')->assertDontSee('Subir en la lista');
    ($this->abrir)(['pagina' => $pagina->id])->call('mountAction', 'eliminar')->call('callMountedAction');
    expect($pagina->fresh()->trashed())->toBeFalse();

    $this->actingAs($this->luis);
    ($this->abrir)(['pagina' => $pagina->id])->assertActionVisible('editarPagina')->assertActionVisible('eliminar');

    auth()->logout();
    $this->get($url)->assertRedirect();
});

test('el equipo crea, ordena, elimina y recupera páginas', function () {
    $this->actingAs($this->luis);
    foreach (['Uno', 'Dos', 'Tres'] as $titulo) {
        ($this->abrir)()->callAction('nuevaPagina', ['titulo' => $titulo, 'contenido' => 'x'])->assertHasNoFormErrors();
    }
    $this->proyecto->paginas()->create(['titulo' => 'README', 'es_readme' => true]);
    expect(($this->orden)())->toBe(['README', 'Uno', 'Dos', 'Tres']);

    $tres = Pagina::firstWhere('titulo', 'Tres');
    ($this->abrir)(['pagina' => $tres->id])->callAction('subir');
    expect(($this->orden)())->toBe(['README', 'Uno', 'Tres', 'Dos']);
    ($this->abrir)(['pagina' => $tres->id])->callAction('bajar')->callAction('bajar');
    expect(($this->orden)())->toBe(['README', 'Uno', 'Dos', 'Tres']);

    $uno = Pagina::firstWhere('titulo', 'Uno');
    ($this->abrir)(['pagina' => $uno->id])->callAction('eliminar');
    expect(($this->orden)())->toBe(['README', 'Dos', 'Tres']);

    ($this->abrir)()->callAction('recuperar', ['pagina' => $uno->id])->assertHasNoFormErrors();
    expect(($this->orden)())->toBe(['README', 'Dos', 'Tres', 'Uno'])
        ->and($uno->fresh()->contenido)->toBe('x');

    ($this->abrir)()->assertActionHidden('eliminar')
        ->assertSee('Editar página')->assertDontSee('Eliminar')->assertDontSee('Subir en la lista');
});

test('el historial guarda cada cambio y permite volver atrás', function () {
    $this->actingAs($this->ana);
    $pagina = ($this->pagina)('Guía', 'Primera');
    $this->actingAs($this->luis);
    ($this->abrir)(['pagina' => $pagina->id])
        ->callAction('editarPagina', ['titulo' => 'Guía nueva', 'contenido' => 'Segunda'])
        ->assertHasNoFormErrors();
    $pagina->fresh()->mover(1);

    $versiones = $pagina->versiones()->get();
    expect($versiones->pluck('contenido')->all())->toBe(['Segunda', 'Primera'])
        ->and($versiones->pluck('user_id')->all())->toBe([$this->luis->id, $this->ana->id]);

    $antigua = ['pagina' => $pagina->id, 'version' => $versiones[1]->id];
    ($this->abrir)($antigua)->assertSee('Primera')->assertSee('Versión del')->callAction('restaurar');
    expect($pagina->fresh()->only(['titulo', 'contenido']))->toBe(['titulo' => 'Guía', 'contenido' => 'Primera'])
        ->and($pagina->versiones()->count())->toBe(3);

    $this->actingAs($this->ajena);
    ($this->abrir)($antigua)->assertSee('Primera')->assertActionHidden('restaurar');
});

test('no se pisa sin avisar lo que otra persona acaba de guardar', function () {
    $this->actingAs($this->ana);
    $pagina = ($this->pagina)('Guía', 'Original');

    $editor = ($this->abrir)(['pagina' => $pagina->id])->mountAction('editarPagina');
    $pagina->update(['contenido' => 'De Luis']);

    $editor->setActionData(['contenido' => 'De Ana'])
        ->callMountedAction()
        ->assertNotified('Alguien ha guardado esta página mientras la editabas');
    expect($pagina->fresh()->contenido)->toBe('De Luis');

    $editor->callMountedAction()->assertNotified('Página guardada');
    expect($pagina->fresh()->contenido)->toBe('De Ana')
        ->and($pagina->versiones()->pluck('contenido')->all())->toBe(['De Ana', 'De Luis', 'Original']);
});

test('no se abren páginas ni versiones de otro proyecto', function () {
    $otro = Proyecto::create(['user_id' => $this->ajena->id, 'nombre' => 'Otro']);
    $ajena = $otro->paginas()->create(['titulo' => 'Ajena', 'contenido' => 'x']);
    $propia = ($this->pagina)('Propia');

    $this->actingAs($this->ana);
    $this->get(ProyectoResource::getUrl('vista', ['record' => $this->proyecto, 'tab' => 'documentacion', 'pagina' => $ajena->id]))->assertNotFound();
    $this->get(ProyectoResource::getUrl('vista', ['record' => $this->proyecto, 'tab' => 'documentacion', 'pagina' => $propia->id, 'version' => PaginaVersion::firstWhere('pagina_id', $ajena->id)->id]))->assertNotFound();
});

test('el Markdown no deja pasar código ni imitar el panel', function () {
    $html = (string) Markdown::render(<<<'MD'
        <script>alert(1)</script> [malo](javascript:alert(1)) <img src="/archivos/a.png" onerror="alert(1)">

        <div style="position:fixed" class="fi-modal" id="x">capa</div>

        <form action="https://example.com"><input type="password" name="clave"></form>

        - [x] hecho

        | a | b |
        |---|---|
        | 1 | 2 |
        MD);

    expect($html)->not->toContain('<script')->not->toContain('href="javascript')->not->toContain('onerror')
        ->not->toContain('style=')->not->toContain('class=')->not->toContain('id=')
        ->not->toContain('<form')->not->toContain('password')
        ->toContain('src="/archivos/a.png"')->toContain('<table>')->toContain('checked type="checkbox" disabled');
});

test('la ficha enseña el README y la búsqueda general lee las páginas', function () {
    $this->proyecto->paginas()->create(['titulo' => 'README', 'es_readme' => true, 'contenido' => '## Cómo empezar']);
    ($this->pagina)('Despliegue', 'Se publica con contenedores');
    $this->actingAs($this->ajena);

    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->set('tab', 'documentacion')
        ->assertSeeHtml(['<h2 id="apartado-cómo-empezar">Cómo empezar</h2>', 'href="#apartado-cómo-empezar"'])
        ->assertSee('Despliegue');

    expect(ProyectoResource::getGlobalSearchResults('contenedores')->sole()->title)->toBe('Biblioteca');
    Pagina::firstWhere('titulo', 'Despliegue')->delete();
    expect(ProyectoResource::getGlobalSearchResults('contenedores'))->toBeEmpty();
});

test('la documentación se lee sin salir de la ficha', function () {
    $this->proyecto->paginas()->create(['titulo' => 'README', 'es_readme' => true, 'contenido' => "# biblioteca\n\nTexto del README\n\n# Otro título"]);
    $guia = ($this->pagina)('Guía', "# Biblioteca\n\nTexto de la guía");
    $guia->update(['contenido' => "# Biblioteca\n\nTexto nuevo"]);
    $this->proyecto->update(['wiki_url' => 'https://example.com/wiki']);
    $this->actingAs($this->ajena);

    // El README no repite el nombre del proyecto, que ya es el título de la ficha.
    $ficha = ($this->abrir)()
        ->assertSee(['Texto del README', 'https://example.com/wiki', 'Guía'])
        ->assertSeeHtml('<h1>Otro título</h1>')->assertDontSeeHtml('<h1>biblioteca</h1>');

    $ficha->call('abrirPagina', $guia->id)->assertSee('Texto nuevo')->assertSeeHtml('<h1>Biblioteca</h1>')->assertDontSee('Texto del README')
        ->mountAction('historial')
        ->call('abrirPagina', $guia->id, $guia->versiones()->get()[1]->id)
        ->assertActionNotMounted()
        ->assertSee(['Texto de la guía', 'Volver a la actual'])
        ->call('abrirPagina')->assertSee('Texto del README');

    // Al volver de otra pestaña, sigue abierta la misma página.
    $ficha->call('abrirPagina', $guia->id)->set('tab', 'resumen')->assertDontSee('Texto nuevo')
        ->set('tab', 'documentacion')->assertSee('Texto nuevo');
});

test('los enlaces antiguos de la documentación llevan a la ficha', function () {
    $pagina = ($this->pagina)('Guía', 'Texto de la guía');
    $antiguo = "/admin/proyectos/{$this->proyecto->id}/documentacion";

    $this->actingAs($this->ajena)->followingRedirects()
        ->get("{$antiguo}?pagina={$pagina->id}&otra=1")->assertOk()->assertSee('Texto de la guía');

    auth()->logout();
    $this->followingRedirects()->get($antiguo)->assertOk()->assertSee('Entra en tu cuenta')->assertDontSee('Biblioteca');
});

test('el índice enlaza cada apartado, aunque se repita', function () {
    [$html, $apartados] = Markdown::conIndice(<<<'MD'
        [ir](#pasos) [fuera](https://example.com/#pasos)

        ## Pasos

        ## Pasos

        ### Detalle & más

        ## <em>¿Qué "falta"?</em>
        MD);

    expect($apartados)->toBe(['apartado-pasos' => 'Pasos', 'apartado-pasos-1' => 'Pasos', 'apartado-qué-falta' => '¿Qué "falta"?'])
        ->and((string) $html)->toContain('href="#apartado-pasos"')->toContain('href="https://example.com/#pasos"')
        ->toContain('<h2 id="apartado-pasos">Pasos</h2>')->toContain('<h2 id="apartado-pasos-1">Pasos</h2>')
        ->toContain('<h3 id="apartado-detalle--más">');
});
