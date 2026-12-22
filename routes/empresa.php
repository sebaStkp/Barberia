<?php

use App\Http\Controllers\Admin\EmpresaConfiguracionController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')
    ->prefix('admin/empresa')
    ->name('admin.empresa.')
    ->controller(EmpresaConfiguracionController::class)
    ->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
    });
