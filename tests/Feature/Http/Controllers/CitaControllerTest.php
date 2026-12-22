<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('barbers cannot view all appointments by changing the scope', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $otroBarbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $otroCliente = Cliente::create(['nombre' => 'Otro cliente', 'telefono' => '70000002']);
    $citaPropia = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);
    Cita::create([
        'barbero_id' => $otroBarbero->id,
        'cliente_id' => $otroCliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '11:00',
        'hora_fin' => '11:30',
        'precio_total' => 30,
    ]);

    $response = $this->actingAs($barbero)->getJson(route('barbero.citas.index', [
        'scope' => 'all',
    ]));

    $response
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $citaPropia->id);
});

test('admins can filter appointments to their own barber account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $barbero = User::factory()->create(['role' => 'barbero']);
    $clientePropio = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $otroCliente = Cliente::create(['nombre' => 'Otro cliente', 'telefono' => '70000002']);
    $citaPropia = Cita::create([
        'barbero_id' => $admin->id,
        'cliente_id' => $clientePropio->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);
    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $otroCliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '11:00',
        'hora_fin' => '11:30',
        'precio_total' => 30,
    ]);

    $this->actingAs($admin)
        ->get(route('barbero.citas.index', ['scope' => 'mine']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Citas/Index')
            ->where('role', 'admin')
            ->where('scope', 'mine')
            ->where('citas.data.0.id', $citaPropia->id)
            ->has('citas.data', 1),
        );
});

test('appointment list rejects an unsupported scope', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->getJson(route('barbero.citas.index', ['scope' => 'other']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('scope');
});

test('admins receive appointments assigned to every barber', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $barbero = User::factory()->create(['role' => 'barbero']);
    $otroBarbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create(['nombre' => 'Cliente uno', 'telefono' => '70000001']);
    $otroCliente = Cliente::create(['nombre' => 'Cliente dos', 'telefono' => '70000002']);

    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);
    Cita::create([
        'barbero_id' => $otroBarbero->id,
        'cliente_id' => $otroCliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '11:00',
        'hora_fin' => '11:30',
        'precio_total' => 30,
    ]);

    $response = $this->actingAs($admin)->getJson(route('barbero.citas.index'));

    $response->assertOk()->assertJsonCount(2, 'data');
});

test('appointment responses include normalized WhatsApp contact and reminder consent', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
        'estado' => 'confirmada',
        'whatsapp_opt_in' => true,
    ]);

    $this->actingAs($barbero)
        ->getJson(route('barbero.citas.index'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $cita->id)
        ->assertJsonPath('data.0.cliente.whatsapp_phone', '59170000001')
        ->assertJsonPath('data.0.whatsapp_opt_in', true);
});

test('barbers cannot set an appointment to pending', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
        'estado' => 'confirmada',
    ]);

    $this->actingAs($barbero)
        ->patchJson(route('barbero.citas.estado', $cita), ['estado' => 'pendiente'])
        ->assertUnprocessable();

    $this->assertDatabaseHas('citas', [
        'id' => $cita->id,
        'estado' => 'confirmada',
    ]);
});
