<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use App\Models\User;
use Inertia\Inertia;

class LandingController extends Controller
{
    public function __invoke()
    {
        return Inertia::render('Welcome', [
            'barberos' => User::whereIn('role', ['admin', 'barbero'])->where('activo', true)
                ->select('id', 'name', 'photo_path')->get(),
            'servicios' => Servicio::where('activo', true)
                ->select('id', 'nombre', 'descripcion', 'duracion_minutos', 'precio', 'photo_path')->get(),
        ]);
    }
}
