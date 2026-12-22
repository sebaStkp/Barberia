<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EmpresaConfiguracionController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Empresa', [
            'empresa' => EmpresaConfiguracion::cached(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre_empresa' => ['required', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitud'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitud'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'nit' => ['nullable', 'string', 'max:40'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_interior' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'color_primario' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_secundario' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_terciario' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $configuration = EmpresaConfiguracion::query()->firstOrCreate(
            ['id' => 1],
            [
                'nombre_empresa' => 'Barber Club',
                'latitud' => null,
                'longitud' => null,
                'color_primario' => '#f59e0b',
                'color_secundario' => '#0f1729',
                'color_terciario' => '#253141',
            ],
        );
        $oldLogoPath = $configuration->logo_path;
        $oldInteriorImagePath = $configuration->imagen_interior_path;
        $configuration->fill(collect($validated)->except(['logo', 'imagen_interior'])->all());

        if ($request->hasFile('logo')) {
            $configuration->logo_path = $request->file('logo')->store('empresa', 'public');
        }

        if ($request->hasFile('imagen_interior')) {
            $configuration->imagen_interior_path = $request->file('imagen_interior')->store('empresa', 'public');
        }

        $configuration->save();
        Cache::forget(EmpresaConfiguracion::CACHE_KEY);

        if ($request->hasFile('logo') && $oldLogoPath && $oldLogoPath !== $configuration->logo_path) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        if ($request->hasFile('imagen_interior') && $oldInteriorImagePath && $oldInteriorImagePath !== $configuration->imagen_interior_path) {
            Storage::disk('public')->delete($oldInteriorImagePath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración de empresa guardada.']);

        return to_route('admin.empresa.edit');
    }
}
