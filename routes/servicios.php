<?php

use App\Http\Controllers\ServicioController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->prefix('admin/servicios')->name('admin.servicios.')->group(function () {
    Route::get('/', [ServicioController::class, 'index'])->name('index');
    Route::post('/', [ServicioController::class, 'store'])->name('store');
    Route::put('/{servicio}', [ServicioController::class, 'update'])->name('update');
    Route::delete('/{servicio}', [ServicioController::class, 'destroy'])->name('destroy');
});