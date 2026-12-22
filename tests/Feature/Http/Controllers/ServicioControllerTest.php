<?php

use App\Models\User;

test('new services are returned as active when no status is supplied', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->postJson(route('admin.servicios.store'), [
        'nombre' => 'Servicio nuevo',
        'duracion_minutos' => 30,
        'precio' => 25,
    ]);

    $response
        ->assertStatus(201)
        ->assertJson([
            'servicio' => [
                'nombre' => 'Servicio nuevo',
                'activo' => true,
            ],
        ]);

    $this->assertDatabaseHas('servicios', [
        'nombre' => 'Servicio nuevo',
        'activo' => true,
    ]);
});
