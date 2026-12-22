<?php

use App\Http\Controllers\CitaController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,barbero')->prefix('barbero/citas')->name('barbero.citas.')->group(function () {
    Route::get('/', [CitaController::class, 'index'])->name('index');
    Route::patch('/{cita}/estado', [CitaController::class, 'cambiarEstado'])->name('estado');
});