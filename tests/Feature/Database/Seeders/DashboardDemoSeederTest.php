<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\DetalleCita;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\DashboardDemoSeeder;
use Illuminate\Support\Carbon;

it('creates repeatable demo clients and appointment statuses for every active barber and admin', function () {
    $this->travelTo(Carbon::parse('2026-12-04 16:00:00', 'America/La_Paz'));

    $service = Servicio::create([
        'nombre' => 'Corte de prueba',
        'duracion_minutos' => 30,
        'precio' => 40,
        'activo' => true,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'activo' => true]);
    $barber = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $barberWithoutServices = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    User::factory()->create(['role' => 'barbero', 'activo' => false]);

    $admin->servicios()->attach($service->id);
    $barber->servicios()->attach($service->id);

    $this->seed(DashboardDemoSeeder::class);
    expect(Cita::query()->count())->toBe(135);

    $this->seed(DashboardDemoSeeder::class);

    expect(Cliente::query()->count())->toBe(45)
        ->and(Cliente::query()->whereHas('citas', fn ($query) => $query->where('barbero_id', $admin->id))->count())->toBe(15)
        ->and(Cliente::query()->whereHas('citas', fn ($query) => $query->where('barbero_id', $barber->id))->count())->toBe(15)
        ->and(Cliente::query()->whereHas('citas', fn ($query) => $query->where('barbero_id', $barberWithoutServices->id))->count())->toBe(15)
        ->and($barberWithoutServices->servicios()->wherePivotNull('deleted_at')->count())->toBe(0)
        ->and(Cita::query()->count())->toBe(135)
        ->and(DetalleCita::query()->count())->toBe(135)
        ->and(Cita::query()->where('estado', 'completada')->count())->toBeGreaterThan(0)
        ->and(Cita::query()->where('estado', 'cancelada')->count())->toBeGreaterThan(0)
        ->and(Cita::query()->where('estado', 'no_asistio')->count())->toBeGreaterThan(0)
        ->and(Cita::query()->where('estado', 'pendiente')->count())->toBe(0)
        ->and(Cita::query()->where('estado', 'confirmada')->count())->toBeGreaterThan(0);
});

it('does not create partial demo data when no active services exist', function () {
    User::factory()->create(['role' => 'barbero', 'activo' => true]);

    expect(fn () => $this->seed(DashboardDemoSeeder::class))
        ->toThrow(RuntimeException::class, 'No hay servicios activos');

    expect(Cliente::query()->count())->toBe(0)
        ->and(Cita::query()->count())->toBe(0);
});
