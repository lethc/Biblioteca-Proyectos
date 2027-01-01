<?php

use App\Filament\Resources\Categorias\CategoriaResource;
use App\Filament\Resources\Categorias\Pages\ListCategorias;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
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

test('cada categoría enseña sus proyectos, y al final los que no tienen', function () {
    Livewire::test(ListCategorias::class)
        ->assertSeeInOrder(['Cliente', 'Trabajos encargados', 'Tienda', 'Pendiente', 'Ana', 'Prácticas', 'Sin proyectos', 'Sin categoría', 'Suelto'])
        ->assertDontSee(['Ver los', 'Todavía no hay categorías']);

    Categoria::create(['nombre' => 'Producto', 'color' => '#A855F7']);
    Livewire::test(ListCategorias::class)->assertSeeInOrder(['Prácticas', 'Producto']);

    Categoria::query()->delete();
    Livewire::test(ListCategorias::class)->assertSee('Todavía no hay categorías');
});

test('con muchos proyectos salen los más recientes y un enlace al resto', function () {
    foreach (range(1, 6) as $n) {
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Encargo {$n}", 'categoria_id' => $this->cliente->id]);
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Nuevo {$n}"]);
    }

    Livewire::test(ListCategorias::class)
        ->assertSeeInOrder(['Encargo 6', 'Encargo 2', 'Ver los 7', 'Nuevo 6', 'Nuevo 2', 'Ver los 7'])
        ->assertDontSee(['Encargo 1', 'Nuevo 1', 'Tienda']);

    $this->get(ProyectoResource::deCategoria($this->cliente->id))->assertSee(['Encargo 1', 'Tienda'])->assertDontSee('Nuevo 1');
    $this->get(ProyectoResource::deCategoria(null))->assertSee(['Nuevo 1', 'Suelto'])->assertDontSee('Encargo 1');
});

test('se cambia un proyecto de categoría sin salir de la lista', function () {
    $this->travel(1)->day();

    Livewire::test(ListCategorias::class)
        ->call('mover', $this->suelto->id, $this->practicas->id)->assertNotified('«Suelto» está ahora en Prácticas')->assertDontSee('Elige una y se guarda')
        ->call('mover', $this->tienda->id)->assertNotified('«Tienda» se ha quedado sin categoría')->assertSee('Elige una y se guarda');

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
        ->callAction('create', ['nombre' => 'Cliente', 'color' => '#ffffff'])->assertHasFormErrors(['nombre' => 'unique']);
    Livewire::test(ListCategorias::class)
        ->callAction('create', ['nombre' => 'Interno', 'color' => 'rojo'])->assertHasFormErrors(['color']);
    Livewire::test(ListCategorias::class)
        ->callAction('create', ['nombre' => 'Interno'])->assertHasNoFormErrors()->assertSee('Interno');

    expect(Categoria::firstWhere('nombre', 'Interno')->color)->not->toBeIn(['#00D084', '#0ea5e9', '#22c55e']);

    $editar = TestAction::make('editar')->arguments(['categoria' => $this->cliente->id]);
    Livewire::test(ListCategorias::class)
        ->mountAction($editar)->assertSchemaStateSet(['nombre' => 'Cliente', 'color' => '#00D084'])
        ->fillForm(['descripcion' => 'Encargos'])->callMountedAction()->assertHasNoFormErrors()->assertSee('Encargos');
});

test('al eliminar una categoría sus proyectos pasan a otra o se quedan sin ninguna', function () {
    $eliminar = fn (Categoria $categoria) => TestAction::make('eliminar')->arguments(['categoria' => $categoria->id]);

    Livewire::test(ListCategorias::class)->callAction($eliminar($this->cliente), ['destino' => $this->cliente->id])->assertHasFormErrors(['destino']);
    Livewire::test(ListCategorias::class)
        ->mountAction($eliminar($this->cliente))->assertMountedActionModalSee(['¿Eliminar «Cliente»?', 'Su proyecto pasa a'])
        ->fillForm(['destino' => $this->practicas->id])->callMountedAction()->assertNotified('Categoría eliminada')->assertDontSee('Cliente');
    expect(Categoria::find($this->cliente->id))->toBeNull()->and($this->tienda->fresh()->categoria_id)->toBe($this->practicas->id);

    Livewire::test(ListCategorias::class)->callAction($eliminar($this->practicas))->assertNotified()->assertSee('Todavía no hay categorías');
    expect(Categoria::count())->toBe(0)->and($this->tienda->fresh()->categoria_id)->toBeNull();
});

test('el tablero enseña todos los proyectos de cada categoría y mueve varios a la vez', function () {
    foreach (range(1, 6) as $n) {
        Proyecto::create(['user_id' => $this->ana->id, 'nombre' => "Encargo {$n}", 'categoria_id' => $this->cliente->id]);
    }
    $this->travel(1)->day();

    Livewire::test(ListCategorias::class)->callAction('cambiarVista');
    $tablero = Livewire::test(ListCategorias::class)->assertSet('vista', 'tablero')
        ->assertSeeInOrder(['Sin categoría', 'Suelto', 'Cliente', 'Encargo 1', 'Encargo 6', 'Tienda', 'Prácticas', 'Sin proyectos'])
        ->assertDontSee(['Ver los', 'Elige una y se guarda'])
        ->call('moverVarias', [$this->suelto->id, $this->tienda->id], $this->practicas->id)->assertNotified('2 proyectos están ahora en Prácticas')
        ->assertSee('No queda ninguno');

    expect($this->practicas->proyectos()->count())->toBe(2)
        ->and($this->tienda->fresh()->updated_at->equalTo($this->tienda->updated_at))->toBeTrue();

    $tablero->call('moverVarias', [$this->suelto->id, $this->tienda->id])->assertNotified('2 proyectos se han quedado sin categoría');
    expect(Proyecto::whereNull('categoria_id')->count())->toBe(2);
});

test('deshacer devuelve cada proyecto a su categoría sin contarlo como trabajo', function () {
    $this->travel(1)->day();

    Livewire::test(ListCategorias::class)->set('vista', 'tablero')
        ->call('moverVarias', [$this->suelto->id, $this->tienda->id], $this->practicas->id)
        ->dispatch('deshacer-movimiento', origenes: [$this->suelto->id => null, $this->tienda->id => $this->cliente->id], destino: $this->practicas->id)
        ->assertNotified('Movimiento deshecho');

    expect($this->suelto->fresh()->categoria_id)->toBeNull()
        ->and($this->tienda->fresh()->categoria_id)->toBe($this->cliente->id)
        ->and($this->tienda->fresh()->updated_at->equalTo($this->tienda->updated_at))->toBeTrue();
});
