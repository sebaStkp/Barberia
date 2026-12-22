<?php

use App\Models\EmpresaConfiguracion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('landing page lists active admins and barbers', function () {
    User::factory()->create(['role' => 'barbero', 'activo' => true]);
    User::factory()->create(['role' => 'admin', 'activo' => true]);
    User::factory()->create(['role' => 'admin', 'activo' => false]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('barberos', 2)
            ->etc(),
        );
});

test('landing page shares the configured interior image with customers', function () {
    Storage::fake('public');
    Storage::disk('public')->put('empresa/interior.webp', 'interior image');
    EmpresaConfiguracion::query()->create([
        'nombre_empresa' => 'Barbería Central',
        'imagen_interior_path' => 'empresa/interior.webp',
        'color_primario' => '#f59e0b',
        'color_secundario' => '#0f1729',
        'color_terciario' => '#253141',
    ]);
    Cache::forget(EmpresaConfiguracion::CACHE_KEY);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where(
                'empresa.imagen_interior_url',
                Storage::disk('public')->url('empresa/interior.webp'),
            )
            ->etc(),
        );
});
