<?php

use App\Filament\Pages\MiPerfil;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Livewire\ChecklistManager;
use App\Models\Proyecto;
use App\Models\ProyectoImagen;
use App\Models\RoadmapItem;
use App\Models\Tecnologia;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('archivos');

    $this->responsable = User::factory()->create();
    $this->miembro = User::factory()->create();
    $this->otro = User::factory()->create();
    $this->admin = tap(User::factory()->create())->syncRoles('admin');

    $this->proyecto = Proyecto::create([
        'user_id' => $this->responsable->id,
        'nombre' => 'Biblioteca',
        'estado' => 'pendiente',
    ]);
    $this->proyecto->miembros()->attach($this->miembro);

    $this->tarea = RoadmapItem::create([
        'proyecto_id' => $this->proyecto->id,
        'responsable_id' => $this->responsable->id,
        'titulo' => 'Diseñar la base',
        'estado' => 'pendiente',
        'progreso' => 0,
        'prioridad' => 'media',
    ]);
});

test('todos los registrados leen cualquier proyecto', function () {
    foreach ([$this->responsable, $this->miembro, $this->otro, $this->admin] as $user) {
        $this->actingAs($user);

        $this->get("/admin/proyectos/{$this->proyecto->id}/vista")->assertOk()->assertSee('Biblioteca');
        $this->get("/admin/proyectos/{$this->proyecto->id}/vista?tab=roadmap")->assertOk()->assertSee('Hoja de ruta');
    }
});

test('solo edita quien participa y solo borra el administrador', function () {
    $url = "/admin/proyectos/{$this->proyecto->id}/edit";

    $this->actingAs($this->otro)->get($url)->assertForbidden();
    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->assertActionHidden('editar');

    foreach ([$this->responsable, $this->miembro] as $user) {
        $this->actingAs($user)->get($url)->assertOk();
        Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->assertActionVisible('editar');
        Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])->assertActionHidden(DeleteAction::class);
    }

    $this->actingAs($this->admin);
    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->callAction(DeleteAction::class);
    expect(Proyecto::count())->toBe(0);
});

test('un miembro guarda el proyecto sin poder cambiar el equipo', function () {
    $this->actingAs($this->miembro);

    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->fillForm(['nombre' => 'Biblioteca 2', 'user_id' => $this->miembro->id, 'miembros' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->proyecto->refresh();
    expect($this->proyecto->nombre)->toBe('Biblioteca 2')
        ->and($this->proyecto->user_id)->toBe($this->responsable->id)
        ->and($this->proyecto->miembros->modelKeys())->toBe([$this->miembro->id]);
});

test('el responsable sí cambia los miembros', function () {
    $this->actingAs($this->responsable);

    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->fillForm(['miembros' => [$this->otro->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->proyecto->refresh()->miembros->modelKeys())->toBe([$this->otro->id]);
});

test('la lista separa los proyectos propios de todos', function () {
    $ajeno = Proyecto::create(['user_id' => $this->otro->id, 'nombre' => 'Ajeno', 'estado' => 'pendiente']);
    $this->actingAs($this->miembro);

    Livewire::test(ListProyectos::class)
        ->assertCanSeeTableRecords([$this->proyecto])
        ->assertCanNotSeeTableRecords([$ajeno])
        ->set('activeTab', 'todos')
        ->assertCanSeeTableRecords([$this->proyecto, $ajeno])
        ->assertActionHidden(TestAction::make(EditAction::class)->table($ajeno));

    $this->actingAs($this->admin);
    Livewire::test(ListProyectos::class)->assertCanSeeTableRecords([$this->proyecto, $ajeno]);
});

test('las tareas y subtareas solo las cambia quien participa', function () {
    $this->actingAs($this->otro);

    $detalle = TestAction::make('verTarea')->arguments(['tarea' => $this->tarea->id]);
    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
        ->assertActionHidden('crearTarea')
        ->assertActionVisible($detalle)
        ->assertActionHidden([$detalle, EditAction::class])
        ->assertActionHidden([$detalle, DeleteAction::class]);

    $subtarea = $this->tarea->checklistItems()->create(['titulo' => 'Tablas', 'orden' => 1]);

    foreach ([
        ['crearSubtarea'], ['toggleChecklist', $subtarea->id], ['editarSubtarea', $subtarea->id],
        ['guardarEdicion'], ['eliminarSubtarea', $subtarea->id], ['reordenarSubtareas', [$subtarea->id]],
    ] as $llamada) {
        Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea])
            ->assertSee('Tablas')
            ->assertDontSee('Nueva subtarea')
            ->call(...$llamada)
            ->assertForbidden();
    }

    $this->actingAs($this->miembro);
    Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->assertActionVisible('crearTarea');
    Livewire::test(ChecklistManager::class, ['roadmapItem' => $this->tarea])
        ->call('toggleChecklist', $subtarea->id)
        ->assertOk();
    expect((bool) $subtarea->refresh()->completado)->toBeTrue();
});

test('los archivos exigen una sesión aprobada', function () {
    $ruta = UploadedFile::fake()->createWithContent('manual.pdf', '%PDF-1.4 prueba')
        ->store('proyectos/manuales', 'archivos');
    $url = route('archivos.ver', $ruta);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->pendiente()->create())->get($url)->assertForbidden();

    $respuesta = $this->actingAs($this->otro)->get($url)->assertOk();
    expect($respuesta->headers->get('content-type'))->toBe('application/pdf')
        ->and($respuesta->headers->get('content-disposition'))->toStartWith('inline');
});

test('un vídeo se puede adelantar y retroceder', function () {
    Storage::disk('archivos')->put('proyectos/videos/demo.mp4', str_repeat('x', 1000));

    $this->actingAs($this->otro)
        ->get(route('archivos.ver', 'proyectos/videos/demo.mp4'), ['Range' => 'bytes=100-199'])
        ->assertStatus(206)
        ->assertHeader('content-length', 100);
});

test('un archivo que puede ejecutar código se descarga en vez de abrirse', function (string $nombre, string $contenido) {
    Storage::disk('archivos')->put("proyectos/manuales/$nombre", $contenido);

    $respuesta = $this->actingAs($this->otro)->get(route('archivos.ver', "proyectos/manuales/$nombre"))->assertOk();

    expect($respuesta->headers->get('content-disposition'))->toStartWith('attachment')
        ->and($respuesta->headers->get('x-content-type-options'))->toBe('nosniff');
})->with([
    ['pagina.html', '<html><script>alert(1)</script></html>'],
    ['dibujo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
]);

test('no se sirven archivos de fuera de los proyectos', function () {
    Storage::disk('archivos')->put('livewire-tmp/secreto.txt', 'x');
    $this->actingAs($this->otro);

    foreach (['livewire-tmp/secreto.txt', 'proyectos/../livewire-tmp/secreto.txt', 'proyectos/no-existe.pdf'] as $ruta) {
        $this->get('/archivos/'.$ruta)->assertNotFound();
    }
});

test('la ficha enlaza los archivos por la dirección protegida', function () {
    $this->proyecto->update([
        'manual_tecnico' => 'proyectos/manuales/a.pdf',
        'arquitectura_archivo' => 'proyectos/arquitectura/b.pdf',
        'video_local' => 'proyectos/videos/c.mp4',
    ]);
    ProyectoImagen::create(['proyecto_id' => $this->proyecto->id, 'ruta' => 'proyectos/galeria/d.png', 'orden' => 0]);
    $this->actingAs($this->otro);

    foreach (['manuales/a.pdf' => 'documentacion', 'arquitectura/b.pdf' => 'tecnica', 'videos/c.mp4' => 'resumen', 'galeria/d.png' => 'resumen'] as $ruta => $tab) {
        Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])
            ->set('tab', $tab)
            ->assertSee(route('archivos.ver', "proyectos/$ruta"), false)
            ->assertDontSee('/storage/proyectos', false);
    }
});

test('la ficha y las tareas limpian el código malicioso y conservan el formato', function () {
    $malo = '<p><strong>Texto</strong></p><img src="x" onerror="alert(1)"><script>alert(2)</script>';
    $this->proyecto->update([
        'objetivo' => $malo,
        'arquitectura_descripcion' => $malo,
        'video_url' => "https://youtu.be/abc';alert(3);'",
    ]);
    $this->tarea->update(['descripcion' => $malo]);
    $this->actingAs($this->otro);

    // La tarea va primero: tras una petición de Livewire, Filament ya no deja montar componentes sueltos.
    $html = view('filament.roadmap.detalle-tarea', ['tarea' => $this->tarea])->render();
    expect($html)->toContain('<strong>Texto</strong>')->not->toContain('onerror')->not->toContain('alert(2)');

    foreach (['resumen', 'tecnica'] as $tab) {
        $html = Livewire::test(VistaProyecto::class, ['record' => $this->proyecto->id])->set('tab', $tab)->html();
        expect($html)->not->toContain('onerror')->not->toContain('alert(')->toContain('<strong>Texto</strong>');
    }
});

test('el nombre de una tecnología se muestra como texto', function () {
    $tecnologia = Tecnologia::create(['nombre' => '<img src=x onerror=alert(1)>', 'slug' => 'x"onerror="alert(2)']);
    $this->otro->tecnologias()->attach($tecnologia);
    $this->actingAs($this->otro);

    $pagina = Livewire::test(MiPerfil::class)->assertSeeHtml('&lt;img src=x onerror');
    $leyendo = $pagina->html();
    $editando = $pagina->call('editar', 'tecnologias')->html();
    // El navegador pide la lista aparte al abrir el campo.
    $opciones = json_encode($pagina->instance()->form->getComponent('tecnologias')->getOptionsForJs(), JSON_UNESCAPED_SLASHES);
    expect($opciones)->toContain('&lt;img src=x onerror');

    foreach ([$leyendo, $editando, $opciones] as $html) {
        expect($html)
            ->not->toContain('<img src=x onerror')
            ->not->toContain('\u003Cimg src=x onerror')
            ->not->toContain('x"onerror="')
            ->not->toContain('x\"onerror=');
    }
});

test('el botón volver no sale del sitio', function () {
    $this->actingAs($this->otro);
    $vista = "/admin/proyectos/{$this->proyecto->id}/vista";

    foreach (['javascript:alert(1)', 'https://malo.example/', url('/').'.malo.example/'] as $from) {
        $this->get($vista.'?from='.urlencode($from))->assertOk()->assertDontSee('href="'.e($from), false);
    }

    $bueno = url('/admin/practicantes');
    $this->get($vista.'?from='.urlencode($bueno))->assertOk()->assertSee('href="'.$bueno.'"', false);
});

test('la migración pasa los archivos de la carpeta pública a la privada', function () {
    Storage::fake('public')->put('proyectos/manuales/viejo.pdf', 'contenido');
    Storage::disk('public')->put('avatars/foto.png', 'x');

    (require database_path('migrations/2026_12_30_130000_move_project_files_to_private_storage.php'))->up();

    expect(Storage::disk('archivos')->get('proyectos/manuales/viejo.pdf'))->toBe('contenido')
        ->and(Storage::disk('public')->exists('proyectos/manuales/viejo.pdf'))->toBeFalse()
        ->and(Storage::disk('public')->exists('avatars/foto.png'))->toBeTrue();
});

test('un manual subido desde el formulario queda en la carpeta privada', function () {
    Storage::fake('public');
    $this->actingAs($this->responsable);

    Livewire::test(EditProyecto::class, ['record' => $this->proyecto->id])
        ->fillForm(['manual_tecnico' => UploadedFile::fake()->create('manual.pdf', 20, 'application/pdf')])
        ->call('save')
        ->assertHasNoFormErrors();

    $ruta = $this->proyecto->refresh()->manual_tecnico;

    expect($ruta)->toStartWith('proyectos/')
        ->and(Storage::disk('archivos')->exists($ruta))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
