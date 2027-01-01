<?php

use App\Filament\Pages\MiPerfil;
use App\Models\Grupo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('archivos');
    Filament::setCurrentPanel('admin');
    $grupo = Grupo::create(['nombre' => 'Web']);
    $this->ana = User::factory()->create(['name' => 'Ana Torres', 'grupo_id' => $grupo->id]);
    $this->luis = User::factory()->create(['grupo_id' => $grupo->id]);
    $this->actingAs($this->ana);
});

function subirFoto(string $nombre = 'yo.png'): string
{
    // Un PNG de un píxel: las imágenes de prueba de Laravel necesitan la extensión GD.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    Livewire::test(MiPerfil::class)
        ->call('editar', 'foto')
        // Como en el navegador: al elegir otra, la que había sale del campo.
        ->set('data.avatar', [])
        ->set('data.avatar', [UploadedFile::fake()->createWithContent($nombre, $png)])
        ->call('save')
        ->assertHasNoErrors();

    return auth()->user()->refresh()->avatar;
}

test('la foto se ve en el menú, en la lista y en el perfil', function () {
    $foto = subirFoto();
    expect($foto)->toStartWith('avatares/');
    $url = route('archivos.ver', $foto);

    $this->get('/admin/mi-perfil')->assertSee($url, false);

    $this->actingAs($this->luis);
    $this->get('/admin/practicantes')->assertSee($url, false);
    $this->get("/admin/practicantes/{$this->ana->id}")->assertSee($url, false);
    $this->get($url)->assertOk()->assertHeader('content-type', 'image/png');

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('guardar otra vez conserva la foto, y cambiarla o quitarla borra la anterior', function () {
    $primera = subirFoto();
    Livewire::test(MiPerfil::class)->call('editar', 'foto')->call('save')->assertHasNoErrors();
    Livewire::test(MiPerfil::class)->call('editar', 'contacto')->set('data.telefono', '+51900000000')->call('save')->assertHasNoErrors();
    expect($this->ana->refresh()->avatar)->toBe($primera);
    Storage::disk('archivos')->assertExists($primera);

    $segunda = subirFoto('otra.png');
    Storage::disk('archivos')->assertMissing($primera)->assertExists($segunda);

    Livewire::test(MiPerfil::class)->call('editar', 'foto')->set('data.avatar', [])->call('save');
    expect($this->ana->refresh()->avatar)->toBeNull();
    Storage::disk('archivos')->assertMissing($segunda);
});

test('no se acepta otro tipo de archivo ni la ruta de un archivo ajeno', function () {
    Livewire::test(MiPerfil::class)
        ->call('editar', 'foto')
        ->set('data.avatar', [UploadedFile::fake()->createWithContent('yo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])
        ->call('save')
        ->assertHasErrors();

    Storage::disk('archivos')->put('proyectos/manuales/ajeno.pdf', 'x');
    Livewire::test(MiPerfil::class)->call('editar', 'foto')->set('data.avatar', ['x' => 'proyectos/manuales/ajeno.pdf'])->call('save');

    expect($this->ana->refresh()->avatar)->toBeNull();
    Storage::disk('archivos')->assertExists('proyectos/manuales/ajeno.pdf');
});

test('sin foto se dibujan las iniciales sin pedirlas a otra web', function () {
    expect(Filament::getUserAvatarUrl($this->ana))->toStartWith('data:image/svg+xml;base64,');
    $this->get('/admin')->assertOk()->assertDontSee('ui-avatars.com');

    $this->ana->name = '<b> &x';
    expect(simplexml_load_string(base64_decode(str(Filament::getUserAvatarUrl($this->ana))->after(','))))->not->toBeFalse();
});
