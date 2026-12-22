<?php

use App\Http\Controllers\ReservaController;
use Illuminate\Support\Facades\Route;

Route::prefix('reservas')->name('reservas.')->group(function () {
    Route::get('/nueva', [ReservaController::class, 'create'])->name('create');
    Route::post('/disponibilidad', [ReservaController::class, 'consultarDisponibilidad'])->name('disponibilidad');
    Route::post('/agendar', [ReservaController::class, 'agendar'])->name('agendar');
});