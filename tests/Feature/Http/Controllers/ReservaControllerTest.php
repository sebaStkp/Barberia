<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\HorarioAtencion;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('reservation page lists active admins and barbers with active assigned services', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $barberoSinServicios = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'activo' => true]);

    $servicioAsignado = Servicio::create([
        'nombre' => 'Corte asignado',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $servicioNoAsignado = Servicio::create([
        'nombre' => 'Corte no asignado',
        'duracion_minutos' => 45,
        'precio' => 45,
        'activo' => true,
    ]);
    $servicioInactivo = Servicio::create([
        'nombre' => 'Servicio inactivo',
        'duracion_minutos' => 60,
        'precio' => 60,
        'activo' => false,
    ]);

    $barbero->servicios()->attach([$servicioAsignado->id, $servicioInactivo->id]);
    $admin->servicios()->attach($servicioNoAsignado->id);

    $this->get(route('reservas.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reservas/Create')
            ->has('barberos', 2)
            ->where('barberos.0.id', $barbero->id)
            ->has('barberos.0.servicios', 1)
            ->where('barberos.0.servicios.0.id', $servicioAsignado->id)
            ->missing('servicios')
            ->etc(),
        );
});

test('availability returns 422 when the selected service is not assigned to the barber', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Servicio de otro barbero',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);

    $this->postJson(route('reservas.disponibilidad'), [
        'barbero_id' => $barbero->id,
        'fecha' => today()->addDay()->toDateString(),
        'servicios_ids' => [$servicio->id],
    ])
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.servicios_ids.0',
            'El barbero seleccionado no tiene asignado uno o más servicios activos.',
        );
});

test('availability includes booked appointment times as unavailable without making them selectable', function () {
    $this->travelTo(Carbon::parse('2026-03-10 10:00:00', 'America/La_Paz'));

    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Corte',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $barbero->servicios()->attach($servicio->id);

    $fecha = '2026-03-11';
    HorarioAtencion::create([
        'barbero_id' => $barbero->id,
        'dia_semana' => Carbon::parse($fecha)->dayOfWeek,
        'hora_apertura' => '09:00:00',
        'hora_cierre' => '18:00:00',
        'inicio_almuerzo' => '13:00:00',
        'fin_almuerzo' => '14:00:00',
        'intervalo_minutos' => 60,
    ]);

    $cliente = Cliente::create([
        'nombre' => 'Cliente con reserva',
        'telefono' => '70000001',
    ]);
    Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => $fecha,
        'hora_inicio' => '15:00:00',
        'hora_fin' => '15:30:00',
        'precio_total' => 30,
        'estado' => 'confirmada',
    ]);

    $this->postJson(route('reservas.disponibilidad'), [
        'barbero_id' => $barbero->id,
        'fecha' => $fecha,
        'servicios_ids' => [$servicio->id],
    ])
        ->assertOk()
        ->assertJsonPath('horarios', [
            ['hora' => '09:00', 'disponible' => true],
            ['hora' => '10:00', 'disponible' => true],
            ['hora' => '11:00', 'disponible' => true],
            ['hora' => '12:00', 'disponible' => true],
            ['hora' => '14:00', 'disponible' => true],
            ['hora' => '15:00', 'disponible' => false],
            ['hora' => '16:00', 'disponible' => true],
            ['hora' => '17:00', 'disponible' => true],
        ])
        ->assertJsonPath('horas_disponibles', [
            '09:00',
            '10:00',
            '11:00',
            '12:00',
            '14:00',
            '16:00',
            '17:00',
        ]);
});

test('reservation returns 422 and creates nothing when a service is not assigned to the barber', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Servicio de otro barbero',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);

    $this->postJson(route('reservas.agendar'), [
        'barbero_id' => $barbero->id,
        'fecha_cita' => today()->addDay()->toDateString(),
        'hora_inicio' => '10:00',
        'servicios_ids' => [$servicio->id],
        'nombre_cliente' => 'Cliente de prueba',
        'telefono_cliente' => '70000000',
    ])
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.servicios_ids.0',
            'El barbero seleccionado no tiene asignado uno o más servicios activos.',
        );

    $this->assertDatabaseCount('citas', 0);
    $this->assertDatabaseCount('clientes', 0);
});

test('reservation accepts an active admin with the selected service assigned', function () {
    $admin = User::factory()->create(['role' => 'admin', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Servicio administrativo',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $admin->servicios()->attach($servicio->id);

    $this->postJson(route('reservas.agendar'), [
        'barbero_id' => $admin->id,
        'fecha_cita' => today()->addDay()->toDateString(),
        'hora_inicio' => '10:00',
        'servicios_ids' => [$servicio->id],
        'nombre_cliente' => 'Cliente de prueba',
        'telefono_cliente' => '70000000',
    ])
        ->assertCreated()
        ->assertJsonPath('mensaje', 'Cita reservada con éxito.');

    $this->assertDatabaseHas('citas', [
        'barbero_id' => $admin->id,
        'fecha_cita' => today()->addDay()->toDateString().' 00:00:00',
        'hora_inicio' => '10:00:00',
        'whatsapp_opt_in' => false,
    ]);
});

test('reservation creates an appointment when its services are assigned to the selected barber', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Corte asignado',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $barbero->servicios()->attach($servicio->id);
    $fecha = today()->addDay()->toDateString();

    $this->postJson(route('reservas.agendar'), [
        'barbero_id' => $barbero->id,
        'fecha_cita' => $fecha,
        'hora_inicio' => '10:00',
        'servicios_ids' => [$servicio->id],
        'nombre_cliente' => 'Cliente de prueba',
        'telefono_cliente' => '70000000',
    ])
        ->assertCreated()
        ->assertJsonPath('mensaje', 'Cita reservada con éxito.');

    $this->assertDatabaseHas('citas', [
        'barbero_id' => $barbero->id,
        'fecha_cita' => $fecha.' 00:00:00',
        'hora_inicio' => '10:00:00',
    ]);
});

test('reservation stores a normalized Bolivian phone and the explicit WhatsApp consent', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Corte asignado',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $barbero->servicios()->attach($servicio->id);

    $this->postJson(route('reservas.agendar'), [
        'barbero_id' => $barbero->id,
        'fecha_cita' => today()->addDay()->toDateString(),
        'hora_inicio' => '10:00',
        'servicios_ids' => [$servicio->id],
        'nombre_cliente' => 'Cliente de prueba',
        'telefono_cliente' => '+591 7000-0000',
        'whatsapp_opt_in' => true,
    ])->assertCreated();

    $this->assertDatabaseHas('clientes', ['telefono' => '59170000000']);
    $this->assertDatabaseHas('citas', ['whatsapp_opt_in' => true]);
});

test('reservation rejects an invalid WhatsApp phone number', function () {
    $barbero = User::factory()->create(['role' => 'barbero', 'activo' => true]);
    $servicio = Servicio::create([
        'nombre' => 'Corte asignado',
        'duracion_minutos' => 30,
        'precio' => 30,
        'activo' => true,
    ]);
    $barbero->servicios()->attach($servicio->id);

    $this->postJson(route('reservas.agendar'), [
        'barbero_id' => $barbero->id,
        'fecha_cita' => today()->addDay()->toDateString(),
        'hora_inicio' => '10:00',
        'servicios_ids' => [$servicio->id],
        'nombre_cliente' => 'Cliente de prueba',
        'telefono_cliente' => '123',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('telefono_cliente');

    $this->assertDatabaseCount('citas', 0);
    $this->assertDatabaseCount('clientes', 0);
});
