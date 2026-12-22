<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    require __DIR__ . '/servicios.php';
    require __DIR__ . '/barberos.php';
    require __DIR__ . '/citas.php';
    require __DIR__ . '/clientes.php';
    require __DIR__ . '/reportes.php';
    require __DIR__ . '/empresa.php';
});

require __DIR__.'/reservas.php';
require __DIR__.'/settings.php';
