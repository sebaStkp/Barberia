<?php

use App\Http\Controllers\BarberoController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin/barberos')->name('admin.barberos.')->group(function () {
    Route::get('/', [BarberoController::class, 'index'])->name('index');
    Route::post('/', [BarberoController::class, 'store'])->name('store');
    Route::put('/{barbero}', [BarberoController::class, 'update'])->name('update');
    Route::patch('/{barbero}/desactivar', [BarberoController::class, 'desactivar'])->name('desactivar');
    Route::post('/{barbero}/horarios', [BarberoController::class, 'sincronizarHorarios'])->name('horarios');
    Route::post('/{barbero}/servicios', [BarberoController::class, 'sincronizarServicios'])->name('servicios');
});

Route::middleware('role:admin,barbero')->prefix('barbero')->name('barbero.')->group(function () {
    Route::get('/horarios', [BarberoController::class, 'miHorario'])->name('horarios');
    Route::post('/horarios', [BarberoController::class, 'guardarMiHorario'])->name('horarios.store');
    Route::get('/servicios', [BarberoController::class, 'misServicios'])->name('servicios');
    Route::post('/servicios', [BarberoController::class, 'guardarMisServicios'])->name('servicios.store');
});