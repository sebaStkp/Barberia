<?php

use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')
    ->prefix('admin/reportes')
    ->name('admin.reportes.')
    ->controller(ReporteController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/exportar/csv', 'csv')->name('csv');
        Route::get('/imprimir', 'print')->name('print');
    });
