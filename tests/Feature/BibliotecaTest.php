<?php

use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Categorias\CategoriaResource;
use App\Filament\Resources\Categorias\Pages\ManageCategorias;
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
use Filament\Actions\Testing\TestAction;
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

test('solo el administrador cambia la lista de categorías', function () {
    $this->actingAs($this->ana)->get(CategoriaResource::getUrl())->assertForbidden();
    expect(CategoriaResource::canCreate())->toBeFalse();

    $this->actingAs($this->jefe)->get(CategoriaResource::getUrl())->assertOk()->assertSee('Prácticas');
    Livewire::test(ManageCategorias::class)
        ->callAction('create', ['nombre' => 'Cliente', 'color' => '#ffffff'])
        ->assertHasFormErrors(['nombre' => 'unique']);
    Livewire::test(ManageCategorias::class)
        ->callAction('create', ['nombre' => 'Interno', 'color' => 'rojo'])
        ->assertHasFormErrors(['color']);
    Livewire::test(ManageCategorias::class)
        ->callAction('create', ['nombre' => 'Interno', 'color' => '#A855F7'])
        ->assertHasNoFormErrors();
    expect(Categoria::where('nombre', 'Interno')->exists())->toBeTrue();
});

test('eliminar una categoría conserva sus proyectos', function () {
    $this->actingAs($this->jefe);
    Livewire::test(ManageCategorias::class)->callAction(TestAction::make('delete')->table($this->cliente));

    expect(Categoria::find($this->cliente->id))->toBeNull()
        ->and($this->tienda->fresh())->not->toBeNull()
        ->and($this->tienda->fresh()->categoria_id)->toBeNull();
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

test('los proyectos se filtran por categoría, tecnología, grupo y estado', function () {
    $laravel = Tecnologia::create(['nombre' => 'Laravel', 'slug' => 'laravel']);
    Tecnologia::create(['nombre' => 'Sin usar', 'slug' => 'sin-usar']);
    foreach (['frontend', 'backend'] as $area) {
        ProyectoTecnologiaArea::create(['proyecto_id' => $this->tienda->id, 'tecnologia_id' => $laravel->id, 'area' => $area]);
    }
    $this->informe->miembros()->attach($this->ana);
    $this->actingAs($this->jefe);
    $lista = fn () => Livewire::test(ListProyectos::class);

    $lista()->filterTable('categoria', [$this->cliente->id])
        ->assertCanSeeTableRecords([$this->tienda])
        ->assertCanNotSeeTableRecords([$this->informe, $this->suelto]);
    $lista()->filterTable('categoria', ['__empty'])
        ->assertCanSeeTableRecords([$this->suelto])
        ->assertCanNotSeeTableRecords([$this->tienda, $this->informe]);
    $lista()->filterTable('tecnologia', [$laravel->id])
        ->assertCanSeeTableRecords([$this->tienda])
        ->assertCountTableRecords(1);
    $lista()->filterTable('grupo', $this->web->id)
        ->assertCanSeeTableRecords([$this->tienda, $this->informe])
        ->assertCanNotSeeTableRecords([$this->suelto]);
    $lista()->filterTable('estado', ['en_progreso'])
        ->assertCanSeeTableRecords([$this->tienda])
        ->assertCountTableRecords(1);
    $lista()->filterTable('grupo', $this->datos->id)->filterTable('categoria', [$this->practicas->id])
        ->assertCanSeeTableRecords([$this->informe])
        ->assertCountTableRecords(1);
});

test('el buscador mira también la descripción y el responsable', function () {
    $this->actingAs($this->jefe);
    Livewire::test(ListProyectos::class)->searchTable('zapatos')
        ->assertCanSeeTableRecords([$this->tienda])->assertCountTableRecords(1);
    Livewire::test(ListProyectos::class)->searchTable('Marta')
        ->assertCanSeeTableRecords([$this->informe, $this->suelto])->assertCountTableRecords(2);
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
