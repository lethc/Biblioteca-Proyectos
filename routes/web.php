<?php

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Http\Controllers\ArchivoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portada')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

// La documentación tenía su propia página: los enlaces guardados siguen sirviendo.
Route::get('admin/proyectos/{proyecto}/documentacion', fn (Request $request, string $proyecto) => redirect()->to(
    ProyectoResource::getUrl('vista', [
        'record' => $proyecto,
        'tab' => 'documentacion',
        ...$request->only(['pagina', 'version']),
    ], panel: 'admin'),
))->whereNumber('proyecto');

Route::get('archivos/{ruta}', ArchivoController::class)
    ->where('ruta', '.*')
    ->middleware('auth')
    ->name('archivos.ver');

require __DIR__.'/settings.php';
