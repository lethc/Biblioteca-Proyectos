<?php

use App\Filament\Resources\Categorias\CategoriaResource;
use App\Filament\Resources\Categorias\Pages\ListCategorias;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Categoria::query()->delete();
    $this->cliente = Categoria::create(['nombre' => 'Cliente', 'descripcion' => 'Trabajos encargados', 'color' => '#00D084']);
    $this->practicas = Categoria::create(['nombre' => 'Prácticas', 'color' => '#0EA5E9']);
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->tienda = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Tienda', 'categoria_id' => $this->cliente->id]);
    $this->suelto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Suelto']);
    $this->jefe = tap(User::factory()->create(['name' => 'Jefe']))->syncRoles('admin');
    $this->actingAs($this->jefe);
});

test('la ficha de una categoría enseña sus proyectos', function () {
    Livewire::test(ListCategorias::class)
        ->assertSeeInOrder(['Cliente', 'Prácticas', 'Sin categoría', 'Nueva categoría', 'Trabajos encargados', 'Proyectos', 'Tienda', 'Pendiente', 'Ana', 'Borrar la categoría'])
        ->assertDontSee(['Ver los', 'Suelto</a>', 'Todavía no hay categorías'], false)
        ->set('elegido', (string) $this->practicas->id)->assertSee('Sin proyectos')
        ->set('elegido', ListCategorias::SUELTOS)->assertSee('Suelto')->assertDontSee('Borrar la categoría');

    Categoria::create(['nombre' => 'Producto', 'color' => '#A855F7']);
    Livewire::test(ListCategorias::class)->assertSeeInOrder(['Prácticas', 'Producto']);

    $this->get(CategoriaResource::getUrl('index', ['categoria' => $this->practicas->id]))->assertOk()->assertSee('Sin proyectos');
    $this->get(CategoriaResource::getUrl('index').'?categoria[x][]=1')->assertOk()->assertSee('Tienda');

    Categoria::query()->delete();
    Livewire::test(ListCategorias::class)->assertSee('Todavía no hay categorías');
});

test('con muchos proyectos salen los más recientes y un enlace al resto', function () {
    foreach (range(1, 16) as $n) {
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Encargo {$n}.", 'categoria_id' => $this->cliente->id]);
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Nuevo {$n}."]);
    }

    $nombres = fn ($pagina) => $pagina->viewData('proyectos')->pluck('nombre')->all();
    $pagina = Livewire::test(ListCategorias::class)->assertSee('Ver los 17 proyectos');
    expect($nombres($pagina))->toHaveCount(15)->toContain('Encargo 16.', 'Encargo 2.')->not->toContain('Encargo 1.', 'Tienda');
    $pagina->set('elegido', ListCategorias::SUELTOS)->assertSee('Ver los 17 proyectos');
    expect($nombres($pagina))->toContain('Nuevo 16.')->not->toContain('Nuevo 1.');

    $this->get(ProyectoResource::deCategoria($this->cliente->id))->assertSee(['Encargo 16.', 'Encargo 5.'])->assertDontSee('Nuevo 16.');
    $this->get(ProyectoResource::deCategoria(null))->assertSee('Nuevo 16.')->assertDontSee('Encargo 16.');
});

test('se cambia un proyecto de categoría sin salir de la ficha', function () {
    $this->travel(1)->day();

    Livewire::test(ListCategorias::class)
        ->set('elegido', (string) $this->practicas->id)
        ->assertFormFieldExists('nuevo', 'traer', fn (Select $campo) => $campo->getOptions() === [
            $this->suelto->id => 'Suelto',
            $this->tienda->id => 'Tienda (ahora en Cliente)',
        ])
        ->set('nuevo', $this->suelto->id)->assertNotified('«Suelto» está ahora en Prácticas')->assertSet('nuevo', null)
        ->call('mover', $this->tienda->id)->assertNotified('«Tienda» se ha quedado sin categoría');

    expect($this->suelto->fresh()->categoria_id)->toBe($this->practicas->id)
        ->and($this->tienda->fresh()->categoria_id)->toBeNull()
        // No pasa a ser el último proyecto en el que se ha trabajado.
        ->and($this->suelto->fresh()->updated_at->equalTo($this->suelto->updated_at))->toBeTrue();

    Livewire::test(ListCategorias::class)->call('mover', $this->tienda->id, 999)->assertNotFound();
});

test('solo el administrador cambia la lista de categorías', function () {
    $this->actingAs($this->ana)->get(CategoriaResource::getUrl())->assertForbidden();
    Livewire::test(ListCategorias::class)->assertForbidden();
    expect(CategoriaResource::canCreate())->toBeFalse();
});

test('se crean y se editan en una ventana, y cada una estrena color', function () {
    Livewire::test(ListCategorias::class)
        ->callAction('crear', ['nombre' => 'Cliente', 'color' => '#ffffff'])->assertHasFormErrors(['nombre' => 'unique']);
    Livewire::test(ListCategorias::class)
        ->callAction('crear', ['nombre' => 'Interno', 'color' => 'rojo'])->assertHasFormErrors(['color']);
    Livewire::test(ListCategorias::class)
        ->callAction('crear', ['nombre' => 'Interno'])->assertHasNoFormErrors()->assertSee('Interno');

    expect(Categoria::firstWhere('nombre', 'Interno')->color)->not->toBeIn(['#00D084', '#0ea5e9', '#22c55e']);

    $editar = TestAction::make('editar')->arguments(['categoria' => $this->cliente->id]);
    Livewire::test(ListCategorias::class)
        ->mountAction($editar)->assertSchemaStateSet(['nombre' => 'Cliente', 'color' => '#00D084'])
        ->fillForm(['descripcion' => 'Encargos'])->callMountedAction()->assertHasNoFormErrors()->assertSee('Encargos');
});

test('al borrar una categoría sus proyectos pasan a otra o se quedan sin ninguna', function () {
    $borrar = fn (Categoria $categoria) => TestAction::make('borrar')->arguments(['categoria' => $categoria->id]);

    Livewire::test(ListCategorias::class)->callAction($borrar($this->cliente), ['destino' => $this->cliente->id])->assertHasFormErrors(['destino']);
    Livewire::test(ListCategorias::class)
        ->mountAction($borrar($this->cliente))->assertMountedActionModalSee(['¿Borrar «Cliente»?', 'Su proyecto pasa a'])
        ->fillForm(['destino' => $this->practicas->id])->callMountedAction()->assertNotified('Categoría borrada')->assertSet('elegido', null)->assertDontSee('Cliente');
    expect(Categoria::find($this->cliente->id))->toBeNull()->and($this->tienda->fresh()->categoria_id)->toBe($this->practicas->id);

    Livewire::test(ListCategorias::class)->callAction($borrar($this->practicas))->assertNotified()->assertSee('Todavía no hay categorías');
    expect(Categoria::count())->toBe(0)->and($this->tienda->fresh()->categoria_id)->toBeNull();
});
