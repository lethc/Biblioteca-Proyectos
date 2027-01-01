<?php

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Http\Controllers\ArchivoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portada')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

// La documentación, las tareas y el Gantt tenían su propia página: los enlaces guardados siguen sirviendo.
Route::get('admin/proyectos/{proyecto}/documentacion', fn (Request $request, string $proyecto) => redirect()->to(
    ProyectoResource::getUrl('vista', [
        'record' => $proyecto,
        'tab' => 'documentacion',
        ...$request->only(['pagina', 'version']),
    ], panel: 'admin'),
))->whereNumber('proyecto');

Route::get('admin/proyectos/{proyecto}/{pantalla}', fn (string $proyecto) => redirect()->to(
    ProyectoResource::getUrl('vista', ['record' => $proyecto, 'tab' => 'roadmap'], panel: 'admin'),
))->whereNumber('proyecto')->whereIn('pantalla', ['roadmap', 'gantt']);

Route::get('archivos/{ruta}', ArchivoController::class)
    ->where('ruta', '.*')
    ->middleware('auth')
    ->name('archivos.ver');

require __DIR__.'/settings.php';
