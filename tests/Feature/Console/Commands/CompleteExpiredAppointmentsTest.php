<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Support\Carbon;

it('does not automatically complete appointments after their end time', function () {
    $this->travelTo(Carbon::parse('2026-03-10 16:00:00', 'America/La_Paz'));

    $barber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create([
        'nombre' => 'Cliente de prueba',
        'telefono' => '70000001',
    ]);
    $appointment = Cita::create([
        'barbero_id' => $barber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-03-10',
        'hora_inicio' => '15:00:00',
        'hora_fin' => '15:30:00',
        'precio_total' => 25,
        'estado' => 'confirmada',
    ]);

    $this->artisan('citas:completar-pasadas')
        ->expectsOutput('El autocompletado está deshabilitado. Marca la asistencia desde la agenda.')
        ->assertFailed();

    $this->assertDatabaseHas('citas', [
        'id' => $appointment->id,
        'estado' => 'confirmada',
    ]);
});
