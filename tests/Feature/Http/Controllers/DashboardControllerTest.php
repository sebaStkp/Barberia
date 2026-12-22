<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Support\Carbon;

it('limits a barber dashboard to the authenticated barber even when given another barber id', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $barber = User::factory()->create(['role' => 'barbero']);
    $otherBarber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create(['nombre' => 'Cliente', 'telefono' => '70000001']);
    $ownAppointment = Cita::create([
        'barbero_id' => $barber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '14:00:00',
        'hora_fin' => '14:30:00',
        'precio_total' => 40,
        'estado' => 'confirmada',
    ]);
    Cita::create([
        'barbero_id' => $otherBarber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '15:00:00',
        'hora_fin' => '15:30:00',
        'precio_total' => 900,
        'estado' => 'completada',
    ]);

    $this->actingAs($barber)
        ->get(route('dashboard', ['barbero_id' => $otherBarber->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Barbero/Dashboard')
            ->where('dashboardMetrics.appointments_today.0.id', $ownAppointment->id)
            ->where('dashboardMetrics.upcoming_appointment.id', $ownAppointment->id)
            ->where('dashboardMetrics.income_periods.today.current', 0)
            ->has('dashboardMetrics.appointments_today', 1)
            ->etc(),
        );
});

it('filters the admin agenda by barber without narrowing barber shop totals', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $admin = User::factory()->create(['role' => 'admin']);
    $barber = User::factory()->create(['role' => 'barbero']);
    $otherBarber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create(['nombre' => 'Cliente', 'telefono' => '70000002']);
    $selectedAppointment = Cita::create([
        'barbero_id' => $barber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '14:00:00',
        'hora_fin' => '14:30:00',
        'precio_total' => 40,
        'estado' => 'completada',
    ]);
    Cita::create([
        'barbero_id' => $otherBarber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '15:00:00',
        'hora_fin' => '15:30:00',
        'precio_total' => 60,
        'estado' => 'completada',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard', ['barbero_id' => $barber->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('selectedBarberId', $barber->id)
            ->where('dashboardMetrics.income_periods.today.current', 100)
            ->where('dashboardMetrics.appointments_today.0.id', $selectedAppointment->id)
            ->has('dashboardMetrics.appointments_today', 1)
            ->etc(),
        );
});

it('shows only the admin own activity in the personal dashboard tab', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $admin = User::factory()->create(['role' => 'admin']);
    $barber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create(['nombre' => 'Cliente', 'telefono' => '70000003']);
    Cita::create([
        'barbero_id' => $admin->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '14:00:00',
        'hora_fin' => '14:30:00',
        'precio_total' => 30,
        'estado' => 'completada',
    ]);
    Cita::create([
        'barbero_id' => $barber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15',
        'hora_inicio' => '15:00:00',
        'hora_fin' => '15:30:00',
        'precio_total' => 70,
        'estado' => 'completada',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard', ['tab' => 'activity']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('dashboardTab', 'activity')
            ->where('dashboardMetrics.income_periods.today.current', 30)
            ->has('dashboardMetrics.appointments_today', 1)
            ->etc(),
        );
});
