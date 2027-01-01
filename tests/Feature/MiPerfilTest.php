<?php

use App\Filament\Pages\MiPerfil;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use App\Models\User;
use Database\Seeders\DatosDePruebaSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->web = Grupo::create(['nombre' => 'Web']);
    $this->ana = User::factory()->create(['name' => 'Ana Torres', 'grupo_id' => $this->web->id]);
    $this->luis = User::factory()->create(['name' => 'Luis Rojas', 'grupo_id' => $this->web->id]);
    $this->actingAs($this->ana);
});

test('mi perfil se abre para leer, con lo que falta a mano', function () {
    $this->ana->update(['bio' => DatosDePruebaSeeder::textoDelEditor('<p>Estudio software.</p>')]);

    $this->get('/admin/mi-perfil')->assertOk()
        ->assertSee(['Ana Torres', 'Estudio software.', 'Así te ven tu grupo, la gente de tus proyectos y el administrador.', 'Poner'])
        ->assertSeeHtml(["editar('contacto')", "editar('bio')", "editar('experiencia')"])
        ->assertDontSee('Cancelar');
});

test('cada apartado guarda solo lo suyo', function () {
    $php = Tecnologia::create(['nombre' => 'PHP', 'slug' => 'php']);
    $bio = json_decode(DatosDePruebaSeeder::textoDelEditor('<p>Estudio software.</p>'), true);
    $this->ana->update(['telefono' => '+51900000000', 'github_url' => 'https://github.com/ana']);

    $pagina = Livewire::test(MiPerfil::class)
        ->call('editar', 'bio')->assertSee('Cancelar')
        ->set('data.bio', $bio)
        // Lo que no está abierto no se toca, aunque llegue en la petición.
        ->set('data.telefono', '+51911111111')
        ->call('save')->assertNotified('Perfil actualizado')->assertSee('Estudio software.')
        ->call('editar', 'tecnologias')->set('data.tecnologias', [$php->id])->call('save')->assertHasNoErrors();

    $ana = $this->ana->fresh();
    expect($ana->telefono)->toBe('+51900000000')
        ->and($ana->github_url)->toBe('https://github.com/ana')
        ->and($ana->tecnologias->pluck('nombre')->all())->toBe(['PHP']);

    $pagina->call('editar', 'contacto')->assertSet('data.telefono', '+51900000000')
        ->set('data.telefono', '')->call('save');
    expect($this->ana->fresh()->telefono)->toBeNull()
        ->and($this->ana->fresh()->bio)->not->toBeNull();
});

test('el botón de guardar espera a que suba la foto', function () {
    Livewire::test(MiPerfil::class)->call('editar', 'foto')->assertSeeHtml(['id="editar-perfil"', 'x-data="filamentFormButton"'])
        ->call('save')->assertDispatched('refresh-topbar');
});

test('solo se abren los apartados del perfil', function () {
    Livewire::test(MiPerfil::class)->call('editar', 'password')->assertNotFound();

    // Guardar sin nada abierto no borra nada.
    $this->ana->update(['telefono' => '+51900000000']);
    Livewire::test(MiPerfil::class)->call('save');
    expect($this->ana->fresh()->telefono)->toBe('+51900000000');
});

test('un objetivo se marca, se corrige y se quita sin abrir un formulario', function () {
    $this->ana->update(['objetivos' => [['texto' => 'Uno', 'cumplido' => false], ['texto' => 'Dos', 'cumplido' => true]]]);

    $pagina = Livewire::test(MiPerfil::class)
        ->call('marcarObjetivo', 0)
        ->call('marcarObjetivo', 7)
        ->call('editarObjetivo', 1)->assertSet('textoEditando', 'Dos')
        ->set('textoEditando', ' ')->call('guardarObjetivo')->assertHasErrors('textoEditando')
        ->set('textoEditando', 'Dos y medio')->call('guardarObjetivo')->call('guardarObjetivo')->assertHasNoErrors();
    expect($this->ana->fresh()->objetivos)->toBe([['texto' => 'Uno', 'cumplido' => true], ['texto' => 'Dos y medio', 'cumplido' => true]]);

    $pagina->call('quitarObjetivo', 0);
    expect($this->ana->fresh()->objetivos)->toBe([['texto' => 'Dos y medio', 'cumplido' => true]]);

    $this->ana->update(['objetivos' => array_fill(0, 20, ['texto' => 'x', 'cumplido' => false])]);
    Livewire::test(MiPerfil::class)->set('objetivo', 'Otro')->call('crearObjetivo')->assertHasErrors('objetivo');
});

test('el perfil de un compañero es el mismo, sin nada que editar', function () {
    Proyecto::create(['user_id' => $this->ana->id, 'nombre' => 'Agenda'])->miembros()->attach($this->luis);
    $ruta = "/admin/practicantes/{$this->luis->id}";

    $this->get($ruta)->assertOk()
        ->assertSee(['Luis Rojas', 'Todavía no ha completado su perfil.', 'Agenda', 'Miembro, con Ana'])
        ->assertDontSee(['editar(', 'crearObjetivo', 'Biografía', 'Así te ven'], false);

    $this->luis->update(['objetivos' => [['texto' => 'Aprender Docker', 'cumplido' => false]]]);
    $this->get($ruta)->assertSee(['Aprender Docker', 'En curso'])->assertDontSee(['marcarObjetivo', 'Todavía no ha completado'], false);
});
