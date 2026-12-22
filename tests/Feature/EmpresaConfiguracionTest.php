<?php

use App\Models\EmpresaConfiguracion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Cache::forget(EmpresaConfiguracion::CACHE_KEY);
});

test('admin can view the company configuration and shared defaults', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.empresa.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Empresa')
            ->where('empresa.nombre_empresa', 'Barber Club')
            ->where('empresa.google_maps_url', null)
            ->where('empresa.latitud', null)
            ->where('empresa.longitud', null)
            ->where('empresa.color_primario', '#f59e0b')
            ->where('empresa.color_secundario', '#0f1729')
            ->where('empresa.color_terciario', '#253141')
            ->where('empresa.logo_url', null)
            ->where('empresa.imagen_interior_url', null),
        );
});

test('admin can update company details, logo, colors, and cached branding', function () {
    Storage::fake('public');
    $configuration = EmpresaConfiguracion::query()->create([
        'nombre_empresa' => 'Barber Club',
        'google_maps_url' => 'https://maps.app.goo.gl/example',
        'logo_path' => 'empresa/logo-anterior.png',
        'imagen_interior_path' => 'empresa/interior-anterior.webp',
        'color_primario' => '#f59e0b',
        'color_secundario' => '#0f172a',
        'color_terciario' => '#1e293b',
    ]);
    Storage::disk('public')->put('empresa/logo-anterior.png', 'old logo');
    Storage::disk('public')->put('empresa/interior-anterior.webp', 'old interior');
    Cache::forever(EmpresaConfiguracion::CACHE_KEY, $configuration->toArray());
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->patch(route('admin.empresa.update'), [
        'nombre_empresa' => 'Barbería Central',
        'direccion' => 'Av. Principal 123',
        'latitud' => '-17.3935',
        'longitud' => '-66.1570',
        'telefono' => '70000000',
        'nit' => '123456789',
        'logo' => UploadedFile::fake()->image('logo.webp'),
        'imagen_interior' => UploadedFile::fake()->image('interior.webp'),
        'color_primario' => '#b45309',
        'color_secundario' => '#111827',
        'color_terciario' => '#334155',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.empresa.edit'));

    $configuration->refresh();

    expect($configuration->nombre_empresa)->toBe('Barbería Central');
    expect($configuration->direccion)->toBe('Av. Principal 123');
    expect($configuration->google_maps_url)->toBe('https://maps.app.goo.gl/example');
    expect($configuration->latitud)->toBe(-17.3935);
    expect($configuration->longitud)->toBe(-66.157);
    expect($configuration->telefono)->toBe('70000000');
    expect($configuration->nit)->toBe('123456789');
    expect($configuration->color_primario)->toBe('#b45309');
    expect($configuration->color_secundario)->toBe('#111827');
    expect($configuration->color_terciario)->toBe('#334155');
    expect($configuration->logo_path)->toStartWith('empresa/');
    expect($configuration->imagen_interior_path)->toStartWith('empresa/');
    Storage::disk('public')->assertExists($configuration->logo_path);
    Storage::disk('public')->assertExists($configuration->imagen_interior_path);
    Storage::disk('public')->assertMissing('empresa/logo-anterior.png');
    Storage::disk('public')->assertMissing('empresa/interior-anterior.webp');
    expect(Cache::has(EmpresaConfiguracion::CACHE_KEY))->toBeFalse();

    $this->get(route('admin.empresa.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('empresa.nombre_empresa', 'Barbería Central')
            ->where('empresa.google_maps_url', 'https://maps.app.goo.gl/example')
            ->where('empresa.latitud', -17.3935)
            ->where('empresa.longitud', -66.157)
            ->where('empresa.logo_url', Storage::disk('public')->url($configuration->logo_path))
            ->where('empresa.imagen_interior_url', Storage::disk('public')->url($configuration->imagen_interior_path)),
        );
});

test('barbers cannot access company configuration', function () {
    $barber = User::factory()->create(['role' => 'barbero']);

    $this->actingAs($barber)
        ->get(route('admin.empresa.edit'))
        ->assertForbidden();
});

test('guests are redirected away from company configuration', function () {
    $this->get(route('admin.empresa.edit'))
        ->assertRedirect(route('login'));
});

test('company palette colors must be valid hexadecimal values', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.empresa.edit'))
        ->patch(route('admin.empresa.update'), [
            'nombre_empresa' => 'Barbería Central',
            'color_primario' => 'orange',
            'color_secundario' => '#111827',
            'color_terciario' => '#334155',
        ])
        ->assertSessionHasErrors('color_primario');

    expect(EmpresaConfiguracion::query()->first()->nombre_empresa)->toBe('Barber Club');
});

test('company logo and interior image uploads must be valid images', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.empresa.edit'))
        ->patch(route('admin.empresa.update'), [
            'nombre_empresa' => 'Barbería Central',
            'logo' => UploadedFile::fake()->create('logo.txt', 10, 'text/plain'),
            'imagen_interior' => UploadedFile::fake()->create('interior.txt', 10, 'text/plain'),
            'color_primario' => '#b45309',
            'color_secundario' => '#111827',
            'color_terciario' => '#334155',
        ])
        ->assertSessionHasErrors(['logo', 'imagen_interior']);

    Storage::disk('public')->assertDirectoryEmpty('empresa');
});

test('company location coordinates must be within valid ranges', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.empresa.edit'))
        ->patch(route('admin.empresa.update'), [
            'nombre_empresa' => 'Barbería Central',
            'latitud' => '91',
            'longitud' => '-66.157',
            'color_primario' => '#b45309',
            'color_secundario' => '#111827',
            'color_terciario' => '#334155',
        ])
        ->assertSessionHasErrors('latitud');
});

test('company longitude must be within its valid range', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.empresa.edit'))
        ->patch(route('admin.empresa.update'), [
            'nombre_empresa' => 'Barbería Central',
            'latitud' => '-17.3935',
            'longitud' => '181',
            'color_primario' => '#b45309',
            'color_secundario' => '#111827',
            'color_terciario' => '#334155',
        ])
        ->assertSessionHasErrors('longitud');
});

test('company location coordinates must be provided together', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.empresa.edit'))
        ->patch(route('admin.empresa.update'), [
            'nombre_empresa' => 'Barbería Central',
            'latitud' => '-17.3935',
            'longitud' => null,
            'color_primario' => '#b45309',
            'color_secundario' => '#111827',
            'color_terciario' => '#334155',
        ])
        ->assertSessionHasErrors('longitud');
});
