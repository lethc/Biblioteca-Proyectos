<?php

use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\ProyectoTecnologiaArea;
use App\Models\Tecnologia;
use App\Models\User;
use App\Support\RichTextRenderer;
use Database\Seeders\CategoriasSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->web = Grupo::create(['nombre' => 'Web', 'color' => '#2BC2BC']);
    $this->datos = Grupo::create(['nombre' => 'Datos', 'color' => '#EAB308']);
    $this->ana = User::factory()->create(['name' => 'Ana', 'grupo_id' => $this->web->id]);
    $this->marta = User::factory()->create(['name' => 'Marta', 'grupo_id' => $this->datos->id]);
    $this->jefe = tap(User::factory()->create(['name' => 'Jefe']))->syncRoles('admin');

    Categoria::query()->delete();
    $this->cliente = Categoria::create(['nombre' => 'Cliente', 'color' => '#00D084']);
    $this->practicas = Categoria::create(['nombre' => 'Prácticas', 'color' => '#0EA5E9']);

    $this->tienda = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Tienda', 'descripcion' => 'Venta de zapatos', 'categoria_id' => $this->cliente->id, 'estado' => 'en_progreso']);
    $this->informe = Proyecto::create(['user_id' => $this->marta->id, 'nombre' => 'Informe', 'categoria_id' => $this->practicas->id]);
    $this->suelto = Proyecto::create(['user_id' => $this->marta->id, 'nombre' => 'Suelto']);
});

test('la lista inicial de categorías no pisa los cambios del administrador', function () {
    $this->seed(CategoriasSeeder::class);
    expect(Categoria::count())->toBe(2);

    Categoria::query()->delete();
    $this->seed(CategoriasSeeder::class);
    expect(Categoria::count())->toBe(5);
});

test('un practicante elige la categoría de su proyecto', function () {
    $this->actingAs($this->ana);
    Livewire::test(CreateProyecto::class)
        ->fillForm(['nombre' => 'Nuevo', 'categoria_id' => $this->practicas->id])
        ->call('create')
        ->assertHasNoFormErrors();
    expect(Proyecto::firstWhere('nombre', 'Nuevo')->categoria->nombre)->toBe('Prácticas');

    Livewire::test(EditProyecto::class, ['record' => $this->tienda->id])
        ->assertFormSet(['categoria_id' => $this->cliente->id])
        ->fillForm(['categoria_id' => $this->practicas->id])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($this->tienda->fresh()->categoria_id)->toBe($this->practicas->id);
});

test('la ficha muestra la categoría', function () {
    $this->actingAs($this->marta);
    $this->get(ProyectoResource::getUrl('vista', ['record' => $this->tienda]))->assertOk()->assertSee('Cliente');
    $this->get(ProyectoResource::getUrl('vista', ['record' => $this->suelto]))->assertOk()->assertSee('Sin categoría');
});

test('los proyectos se filtran por categoría, tecnología y grupo', function () {
    $laravel = Tecnologia::create(['nombre' => 'Laravel', 'slug' => 'laravel']);
    Tecnologia::create(['nombre' => 'Sin usar', 'slug' => 'sin-usar']);
    foreach (['frontend', 'backend'] as $area) {
        ProyectoTecnologiaArea::create(['proyecto_id' => $this->tienda->id, 'tecnologia_id' => $laravel->id, 'area' => $area]);
    }
    $this->informe->miembros()->attach($this->ana);
    $this->actingAs($this->jefe);
    $con = fn (array $filtros) => proyectosDe(Livewire::test(ListProyectos::class)->set($filtros));

    expect($con(['categorias' => [$this->cliente->id]]))->toBe(['Tienda'])
        ->and($con(['categorias' => [ListProyectos::SIN_CATEGORIA]]))->toBe(['Suelto'])
        ->and($con(['categorias' => [$this->cliente->id, ListProyectos::SIN_CATEGORIA]]))->toBe(['Suelto', 'Tienda'])
        ->and($con(['tecnologias' => [$laravel->id]]))->toBe(['Tienda'])
        ->and($con(['grupos' => [$this->web->id]]))->toBe(['Informe', 'Tienda'])
        ->and($con(['grupos' => [$this->web->id, $this->datos->id]]))->toBe(['Informe', 'Suelto', 'Tienda'])
        ->and($con(['grupos' => [$this->datos->id], 'categorias' => [$this->practicas->id]]))->toBe(['Informe']);

    // Solo se ofrecen las tecnologías que tiene algún proyecto.
    Livewire::test(ListProyectos::class)->assertSee('Laravel')->assertDontSee('Sin usar')
        ->set('categorias', [$this->cliente->id, $this->practicas->id])->assertSee('Cliente y 1 más');
});

test('el buscador mira también la descripción y el equipo', function () {
    $this->informe->miembros()->attach($this->ana);
    $this->actingAs($this->jefe);
    $buscar = fn (string $texto) => proyectosDe(Livewire::test(ListProyectos::class)->set('buscar', $texto));

    expect($buscar('zapatos'))->toBe(['Tienda'])
        ->and($buscar('Marta'))->toBe(['Informe', 'Suelto'])
        ->and($buscar('ana'))->toBe(['Informe', 'Tienda'])
        ->and($buscar('  marta   informe '))->toBe(['Informe']);
});

test('la búsqueda general encuentra proyectos ajenos y abre su ficha', function () {
    $this->actingAs($this->marta);

    $resultado = ProyectoResource::getGlobalSearchResults('zapatos')->sole();
    expect($resultado->title)->toBe('Tienda')
        ->and($resultado->url)->toBe(ProyectoResource::getUrl('vista', ['record' => $this->tienda]))
        ->and($resultado->details)->toBe(['Responsable' => 'Ana', 'Categoría' => 'Cliente']);
});

test('los objetivos se guardan y los ven los compañeros sin ejecutar su HTML', function () {
    $antes = $this->ana->porcentajePerfil();
    $this->actingAs($this->ana);

    Livewire::test(MiPerfil::class)
        ->set('objetivo', 'Aprender <script>alert(1)</script> Docker')->call('crearObjetivo')
        ->set('objetivo', ' Publicar una API ')->call('crearObjetivo')
        ->call('marcarObjetivo', 0)
        ->assertHasNoErrors()
        ->assertSee('1 de 2 cumplidos')
        ->assertDontSeeHtml('<script>alert(1)</script>');

    $ana = $this->ana->fresh();
    expect($ana->objetivos)->toHaveCount(2)
        ->and($ana->objetivos[1])->toBe(['texto' => 'Publicar una API', 'cumplido' => false])
        ->and($ana->porcentajePerfil())->toBe($antes + 10);

    $companera = User::factory()->create(['grupo_id' => $this->web->id]);
    $this->actingAs($companera)->get(route('filament.admin.resources.practicantes.view', $ana))
        ->assertOk()
        ->assertSee('Publicar una API')
        ->assertSee('Cumplido')
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('el perfil no guarda enlaces ni objetivos que no son válidos', function () {
    $this->actingAs($this->ana);

    Livewire::test(MiPerfil::class)
        ->call('editar', 'contacto')
        ->set('data.github_url', 'javascript:alert(1)')
        ->call('save')
        ->assertHasFormErrors(['github_url'])
        ->assertSet('editando', 'contacto')
        ->set('objetivo', '   ')->call('crearObjetivo')->assertHasErrors('objetivo')
        ->set('objetivo', str_repeat('a', 256))->call('crearObjetivo')->assertHasErrors('objetivo');

    expect($this->ana->fresh()->github_url)->toBeNull()
        ->and($this->ana->fresh()->objetivos)->toBeNull();
});

test('la biografía muestra listas numeradas, títulos y enlaces', function () {
    $texto = fn (string $texto, array $marcas = []) => ['type' => 'text', 'text' => $texto, 'marks' => $marcas];
    $html = RichTextRenderer::render(json_encode(['type' => 'doc', 'content' => [
        ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$texto('Sobre mí')]],
        ['type' => 'orderedList', 'content' => [
            ['type' => 'listItem', 'content' => [['type' => 'paragraph', 'content' => [$texto('Uno')]]]],
        ]],
        ['type' => 'paragraph', 'content' => [
            $texto('mi web', [['type' => 'link', 'attrs' => ['href' => 'https://example.com']]]),
            $texto('mala', [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]),
        ]],
    ]]));

    expect($html)->toContain('<h2')->toContain('<ol')->toContain('Uno')
        ->toContain('https://example.com')->not->toContain('javascript:');
    expect(RichTextRenderer::isEmpty('{"type":"doc","content":[{"type":"paragraph"}]}'))->toBeTrue()
        ->and(RichTextRenderer::isEmpty(null))->toBeTrue();
});
