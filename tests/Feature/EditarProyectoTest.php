<?php

use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Proyectos\Schemas\ProyectoEditForm;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use App\Support\IndiceDeProyecto;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('archivos');
    $this->ana = User::factory()->create(['name' => 'Ana']);
    $this->luis = User::factory()->create(['name' => 'Luis']);
    $this->proyecto = Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda']);
    $this->actingAs($this->ana);
    $this->editar = fn () => Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id]);
    $this->imagen = function (string $ruta, int $orden, ?Proyecto $proyecto = null) {
        Storage::disk('archivos')->put($ruta, 'x');

        return ($proyecto ?? $this->proyecto)->imagenes()->create(['ruta' => $ruta, 'orden' => $orden]);
    };
});

test('el índice dice qué tiene y qué le falta a cada apartado', function () {
    $estados = fn () => array_column((new IndiceDeProyecto($this->proyecto->fresh()))->apartados(), 1);

    expect($estados())->toBe([
        'Faltan 4 datos', '1 persona, sin fecha de entrega', 'Sin tecnologías', 'Sin manuales', 'Sin imágenes',
    ]);

    $this->proyecto->update([
        'descripcion' => 'Citas', 'repositorio_url' => 'https://example.com/a', 'objetivo' => '<p>Ordenar</p>',
        'fecha_fin' => '2027-01-22', 'manual_tecnico' => 'proyectos/manuales/a.pdf', 'video_url' => 'https://youtu.be/a',
    ]);
    $this->proyecto->miembros()->attach($this->luis);
    $php = Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']);
    foreach (['frontend', 'backend', 'database'] as $area) {
        $this->proyecto->tecnologias()->attach($php, ['area' => $area]);
    }
    ($this->imagen)('proyectos/imagenes/a.png', 1);

    expect($estados())->toBe([
        'Falta la categoría', '2 personas, hasta el 22 ene', 'Falta la infraestructura',
        'Falta el manual de usuario', '1 imagen y video',
    ]);
});

test('el índice se pone al día al guardar', function () {
    ($this->editar)()
        ->assertSee('Faltan 4 datos')
        ->fillForm(['descripcion' => 'Citas', 'repositorio_url' => 'https://example.com/a'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSee('Faltan la categoría y el objetivo');
});

test('a un miembro no se le habla del equipo, que no puede cambiar', function () {
    $this->proyecto->miembros()->attach($this->luis);

    ($this->editar)()->assertSee('Equipo y fechas')->assertFormFieldVisible('miembros');

    $this->actingAs($this->luis);
    ($this->editar)()->assertSee('Estado y fechas')->assertDontSee('Equipo y fechas')->assertFormFieldHidden('miembros');
});

test('lo opcional que está vacío espera detrás de un botón, y se guarda igual', function () {
    $this->proyecto->update(['deploy_qa' => 'https://qa.example.com', 'infra_docs_url' => 'https://example.com/infra']);

    expect(array_keys(array_filter(ProyectoEditForm::abiertos($this->proyecto))))->toBe(['deploy_qa', 'infra']);

    ($this->editar)()
        ->assertSeeHtml("abrir('wiki_url', 'wiki_url')")
        ->assertSeeHtml("abrir('backend', 'backend_repo_url')")
        ->fillForm(['wiki_url' => 'https://example.com/wiki', 'backend_docs_url' => 'https://example.com/api'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->proyecto->refresh())
        ->wiki_url->toBe('https://example.com/wiki')
        ->backend_docs_url->toBe('https://example.com/api')
        ->deploy_qa->toBe('https://qa.example.com');
});

test('se suben varias imágenes de una vez, detrás de las que había', function () {
    $primera = ($this->imagen)('proyectos/imagenes/a.png', 1);

    ($this->editar)()
        // Como el navegador: cada archivo llega por su lado, con una clave propia.
        ->set('data.imagenes.nueva-1', UploadedFile::fake()->create('b.png', 5, 'image/png'))
        ->set('data.imagenes.nueva-2', UploadedFile::fake()->create('c.png', 5, 'image/png'))
        ->call('save')
        ->assertHasNoFormErrors();

    $imagenes = $this->proyecto->imagenes()->get();
    expect($imagenes)->toHaveCount(3)
        ->and($imagenes[0]->is($primera))->toBeTrue()
        ->and($imagenes->pluck('orden')->all())->toBe([1, 2, 3]);
    Storage::disk('archivos')->assertExists($imagenes->pluck('ruta')->all());
});

test('las imágenes se reordenan y se quitan', function () {
    foreach (['a', 'b', 'c'] as $orden => $nombre) {
        ($this->imagen)("proyectos/imagenes/{$nombre}.png", $orden);
    }

    ($this->editar)()
        ->fillForm(['imagenes' => ['proyectos/imagenes/c.png', 'proyectos/imagenes/a.png']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->proyecto->imagenes()->pluck('ruta')->all())
        ->toBe(['proyectos/imagenes/c.png', 'proyectos/imagenes/a.png']);
});

test('no se puede enlazar un archivo de otro proyecto', function () {
    $otro = Proyecto::create(['user_id' => $this->luis->id, 'nombre' => 'Ajeno']);
    ($this->imagen)('proyectos/imagenes/ajena.png', 1, $otro);
    Storage::disk('archivos')->put('proyectos/manuales/ajeno.pdf', 'x');

    ($this->editar)()
        ->set('data.imagenes', ['x' => 'proyectos/imagenes/ajena.png'])
        ->set('data.manual_tecnico', ['x' => 'proyectos/manuales/ajeno.pdf'])
        ->call('save');

    expect($this->proyecto->imagenes()->count())->toBe(0)
        ->and($this->proyecto->refresh()->manual_tecnico)->toBeNull()
        ->and($otro->imagenes()->count())->toBe(1);
});

test('un manual que ya estaba sigue ahí al guardar otra cosa', function () {
    Storage::disk('archivos')->put('proyectos/manuales/a.pdf', 'x');
    $this->proyecto->update(['manual_tecnico' => 'proyectos/manuales/a.pdf']);

    ($this->editar)()->fillForm(['nombre' => 'Agenda 2'])->call('save')->assertHasNoFormErrors();

    expect($this->proyecto->refresh())->nombre->toBe('Agenda 2')->manual_tecnico->toBe('proyectos/manuales/a.pdf');
});

test('descartar vuelve a lo último que se guardó', function () {
    ($this->editar)()
        ->fillForm(['nombre' => 'Otra cosa'])
        ->callAction('descartar')
        ->assertRedirect(ProyectoResource::getUrl('edit', ['record' => $this->proyecto]));

    expect($this->proyecto->refresh()->nombre)->toBe('Agenda');
});

test('se puede escribir en una lista dentro del editor', function () {
    // El texto de una lista está a once niveles, y Livewire corta en diez si no se le dice otra cosa.
    $this->proyecto->update(['objetivo' => '<ul><li><p>Uno</p></li></ul>']);

    ($this->editar)()
        ->set('data.objetivo.content.0.content.0.content.0.content.0.text', 'Dos')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->proyecto->refresh()->objetivo)->toContain('<li><p>Dos</p></li>')
        ->and(config('livewire.payload.max_nesting_depth'))->toBeGreaterThan(20);
});

test('solo el administrador ve cómo borrar el proyecto', function () {
    ($this->editar)()->assertDontSee('Borrar el proyecto')->assertActionHidden(DeleteAction::class);

    $this->actingAs(User::factory()->create()->syncRoles('admin'));
    ($this->editar)()->assertSee('Borrar el proyecto');
});
