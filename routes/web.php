<?php

use App\Http\Controllers\ArchivoController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portada')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::get('archivos/{ruta}', ArchivoController::class)
    ->where('ruta', '.*')
    ->middleware('auth')
    ->name('archivos.ver');

require __DIR__.'/settings.php';
