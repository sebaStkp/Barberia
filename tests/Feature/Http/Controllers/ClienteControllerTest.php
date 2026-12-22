<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('barbers cannot view all clients by changing the scope', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $otroBarbero = User::factory()->create(['role' => 'barbero']);
    $clientePropio = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $otroCliente = Cliente::create(['nombre' => 'Otro cliente', 'telefono' => '70000002']);

    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $clientePropio->id,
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

    $response = $this->actingAs($barbero)->getJson(route('barbero.clientes.index', [
        'buscar' => 'Cliente',
        'scope' => 'all',
    ]));

    $response
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $clientePropio->id);
});

test('admins can filter clients to appointments assigned to their own account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $barbero = User::factory()->create(['role' => 'barbero']);
    $clientePropio = Cliente::create(['nombre' => 'Cliente propio', 'telefono' => '70000001']);
    $otroCliente = Cliente::create(['nombre' => 'Otro cliente', 'telefono' => '70000002']);

    foreach ([$admin, $barbero] as $barber) {
        Cita::create([
            'barbero_id' => $barber->id,
            'cliente_id' => $clientePropio->id,
            'fecha_cita' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'precio_total' => 25,
        ]);
    }

    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $otroCliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '11:00',
        'hora_fin' => '11:30',
        'precio_total' => 30,
    ]);

    $this->actingAs($admin)
        ->getJson(route('barbero.clientes.index', ['scope' => 'mine']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $clientePropio->id)
        ->assertJsonPath('data.0.citas_count', 1);
});

test('client list rejects an unsupported scope', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->getJson(route('barbero.clientes.index', ['scope' => 'other']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('scope');
});

test('barbers cannot access a client served only by another barber', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $otroBarbero = User::factory()->create(['role' => 'barbero']);
    $otroCliente = Cliente::create(['nombre' => 'Otro cliente', 'telefono' => '70000002']);

    Cita::create([
        'barbero_id' => $otroBarbero->id,
        'cliente_id' => $otroCliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '11:00',
        'hora_fin' => '11:30',
        'precio_total' => 30,
    ]);

    $response = $this->actingAs($barbero)->getJson(route('barbero.clientes.show', $otroCliente));

    $response->assertStatus(403);
});

test('admins receive clients served by every barber', function () {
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

    $response = $this->actingAs($admin)->getJson(route('barbero.clientes.index'));

    $response->assertOk()->assertJsonCount(2, 'data');
});

test('the client page shows the name, phone number, and observation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $cliente = Cliente::create([
        'nombre' => 'Carlos Mendoza',
        'telefono' => '70000001',
        'observaciones' => 'Corte clásico con laterales cortos.',
    ]);

    Cita::create([
        'barbero_id' => User::factory()->create(['role' => 'barbero'])->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);

    $this->actingAs($admin)
        ->get(route('barbero.clientes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clientes/Index')
            ->where('clientes.data.0.nombre', 'Carlos Mendoza')
            ->where('clientes.data.0.telefono', '70000001')
            ->where('clientes.data.0.observaciones', 'Corte clásico con laterales cortos.'),
        );
});

test('barbers can update an observation for a client they have served', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Carlos Mendoza',
        'telefono' => '70000001',
        'observaciones' => 'Nota anterior.',
    ]);

    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);

    $response = $this->actingAs($barbero)->put(
        route('barbero.clientes.update', $cliente),
        ['observaciones' => 'Corte clásico con laterales cortos.'],
    );

    $response
        ->assertRedirect()
        ->assertSessionHas('success', 'Observación del cliente actualizada.');
    $this->assertDatabaseHas('clientes', [
        'id' => $cliente->id,
        'observaciones' => 'Corte clásico con laterales cortos.',
    ]);
});

test('admins can update client observations through the JSON endpoint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $cliente = Cliente::create([
        'nombre' => 'Carlos Mendoza',
        'telefono' => '70000001',
    ]);

    $response = $this->actingAs($admin)->putJson(
        route('barbero.clientes.update', $cliente),
        ['observaciones' => 'Prefiere un corte degradado.'],
    );

    $response
        ->assertOk()
        ->assertJsonPath('mensaje', 'Observaciones del cliente actualizadas.')
        ->assertJsonPath('cliente.observaciones', 'Prefiere un corte degradado.');
    $this->assertDatabaseHas('clientes', [
        'id' => $cliente->id,
        'observaciones' => 'Prefiere un corte degradado.',
    ]);
});

test('barbers receive 403 when updating observations for a client they have not served', function () {
    $barbero = User::factory()->create(['role' => 'barbero']);
    $otroBarbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Carlos Mendoza',
        'telefono' => '70000001',
        'observaciones' => 'Nota privada.',
    ]);

    Cita::create([
        'barbero_id' => $otroBarbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => now()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '10:30',
        'precio_total' => 25,
    ]);

    $this->actingAs($barbero)
        ->put(route('barbero.clientes.update', $cliente), [
            'observaciones' => 'Intento de cambio.',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('clientes', [
        'id' => $cliente->id,
        'observaciones' => 'Nota privada.',
    ]);
});

test('observations over 2000 characters are rejected without changing the saved note', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $cliente = Cliente::create([
        'nombre' => 'Carlos Mendoza',
        'telefono' => '70000001',
        'observaciones' => 'Nota vigente.',
    ]);

    $this->actingAs($admin)
        ->put(route('barbero.clientes.update', $cliente), [
            'observaciones' => str_repeat('a', 2001),
        ])
        ->assertSessionHasErrors([
            'observaciones' => __('validation.max.string', [
                'attribute' => 'observaciones',
                'max' => 2000,
            ]),
        ]);

    $this->assertDatabaseHas('clientes', [
        'id' => $cliente->id,
        'observaciones' => 'Nota vigente.',
    ]);
});

test('client search matches names and phone numbers', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $barbero = User::factory()->create(['role' => 'barbero']);
    $clients = [
        Cliente::create(['nombre' => 'Carlos Mendoza', 'telefono' => '70000001']),
        Cliente::create(['nombre' => 'Cliente frecuente', 'telefono' => '79912345']),
        Cliente::create(['nombre' => 'María López', 'telefono' => '71111111']),
    ];

    foreach ($clients as $cliente) {
        Cita::create([
            'barbero_id' => $barbero->id,
            'cliente_id' => $cliente->id,
            'fecha_cita' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'precio_total' => 25,
        ]);
    }

    $byName = $this->actingAs($admin)->getJson(route('barbero.clientes.index', [
        'buscar' => 'Carlos',
        'per_page' => 10,
    ]));
    $byPhone = $this->getJson(route('barbero.clientes.index', [
        'buscar' => '912345',
        'per_page' => 10,
    ]));

    $byName
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'Carlos Mendoza');
    $byPhone
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.telefono', '79912345');
});

test('client pagination returns the requested page size and page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $barbero = User::factory()->create(['role' => 'barbero']);

    for ($number = 1; $number <= 11; $number++) {
        $cliente = Cliente::create([
            'nombre' => sprintf('Cliente %02d', $number),
            'telefono' => sprintf('700000%02d', $number),
        ]);

        Cita::create([
            'barbero_id' => $barbero->id,
            'cliente_id' => $cliente->id,
            'fecha_cita' => now()->toDateString(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
            'precio_total' => 25,
        ]);
    }

    $this->actingAs($admin)
        ->getJson(route('barbero.clientes.index', [
            'per_page' => 10,
            'page' => 2,
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('per_page', 10)
        ->assertJsonPath('total', 11)
        ->assertJsonPath('data.0.nombre', 'Cliente 11');
});

test('client pagination rejects unsupported page sizes', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->getJson(route('barbero.clientes.index', ['per_page' => 12]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});
