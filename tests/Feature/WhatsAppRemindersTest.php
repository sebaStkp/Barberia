<?php

use App\Jobs\SendWhatsAppReminderJob;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

it('queues only opted-in confirmed appointments in the 23 to 24 hour window', function () {
    $this->travelTo(Carbon::parse('2026-03-10 10:00:00'));
    Queue::fake();

    $barbero = User::factory()->create(['role' => 'barbero']);
    $makeCita = function (string $startsAt, array $citaAttributes = [], string $phone = '70000001') use ($barbero): Cita {
        $appointmentAt = Carbon::parse($startsAt);
        $cliente = Cliente::create([
            'nombre' => 'Cliente de prueba',
            'telefono' => $phone,
        ]);

        return Cita::create(array_merge([
            'barbero_id' => $barbero->id,
            'cliente_id' => $cliente->id,
            'fecha_cita' => $appointmentAt->toDateString(),
            'hora_inicio' => $appointmentAt->format('H:i:s'),
            'hora_fin' => $appointmentAt->copy()->addMinutes(30)->format('H:i:s'),
            'precio_total' => 30,
            'estado' => 'confirmada',
            'whatsapp_opt_in' => true,
        ], $citaAttributes));
    };

    $eligible = $makeCita('2026-03-11 09:30:00');
    $makeCita('2026-03-11 08:59:00');
    $makeCita('2026-03-11 10:01:00');
    $makeCita('2026-03-11 09:40:00', ['whatsapp_opt_in' => false]);
    $makeCita('2026-03-11 09:45:00', ['estado' => 'cancelada']);
    $makeCita('2026-03-11 09:46:00', ['estado' => 'completada']);
    $makeCita('2026-03-11 09:47:00', ['recordatorio_enviado_at' => now()]);
    $makeCita('2026-03-11 09:50:00', [], '123');

    $this->artisan('reservas:enviar-recordatorios')
        ->expectsOutput('Se encolaron 1 recordatorios.')
        ->assertSuccessful();

    Queue::assertPushed(
        SendWhatsAppReminderJob::class,
        fn (SendWhatsAppReminderJob $job): bool => $job->citaId === $eligible->id,
    );
    Queue::assertPushed(SendWhatsAppReminderJob::class, 1);
});

it('sends the configured template and marks the reminder as sent', function () {
    $this->travelTo(Carbon::parse('2026-03-10 10:00:00'));
    config([
        'services.whatsapp.token' => 'test-token',
        'services.whatsapp.phone_number_id' => '123456789',
        'services.whatsapp.api_version' => 'v21.0',
        'services.whatsapp.template_name' => 'recordatorio_cita_24h',
        'services.whatsapp.template_lang' => 'es',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/v21.0/123456789/messages' => Http::response([
            'messages' => [['id' => 'wamid.test']],
        ]),
    ]);

    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'telefono' => '59170000001',
    ]);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => '2026-03-11',
        'hora_inicio' => '09:30:00',
        'hora_fin' => '10:00:00',
        'precio_total' => 30,
        'estado' => 'confirmada',
        'whatsapp_opt_in' => true,
    ]);

    (new SendWhatsAppReminderJob($cita))->handle(app(WhatsAppService::class));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v21.0/123456789/messages'
        && $request->hasHeader('Authorization', 'Bearer test-token')
        && $request['to'] === '59170000001'
        && $request['template']['name'] === 'recordatorio_cita_24h'
        && $request['template']['language']['code'] === 'es'
        && $request['template']['components'][0]['parameters'] === [
            ['type' => 'text', 'text' => 'Ana Pérez'],
            ['type' => 'text', 'text' => '11/03/2026'],
            ['type' => 'text', 'text' => '09:30'],
        ]);

    expect($cita->fresh()->recordatorio_enviado_at?->toDateTimeString())->toBe('2026-03-10 10:00:00');
    expect($cita->fresh()->recordatorio_error)->toBeNull();
});

it('records API failures without marking the reminder as sent', function () {
    config([
        'services.whatsapp.token' => 'test-token',
        'services.whatsapp.phone_number_id' => '123456789',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Template is not approved'],
        ], 400),
    ]);

    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'telefono' => '59170000001',
    ]);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => '2026-03-11',
        'hora_inicio' => '09:30:00',
        'hora_fin' => '10:00:00',
        'precio_total' => 30,
        'estado' => 'confirmada',
        'whatsapp_opt_in' => true,
    ]);

    (new SendWhatsAppReminderJob($cita))->handle(app(WhatsAppService::class));

    expect($cita->fresh()->recordatorio_enviado_at)->toBeNull();
    expect($cita->fresh()->recordatorio_error)->toBe('Template is not approved');
});

it('records a connection timeout without interrupting the queued job', function () {
    config([
        'services.whatsapp.token' => 'test-token',
        'services.whatsapp.phone_number_id' => '123456789',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*' => Http::failedConnection(),
    ]);

    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'telefono' => '59170000001',
    ]);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => '2026-03-11',
        'hora_inicio' => '09:30:00',
        'hora_fin' => '10:00:00',
        'precio_total' => 30,
        'estado' => 'confirmada',
        'whatsapp_opt_in' => true,
    ]);

    (new SendWhatsAppReminderJob($cita))->handle(app(WhatsAppService::class));

    expect($cita->fresh()->recordatorio_enviado_at)->toBeNull();
    expect($cita->fresh()->recordatorio_error)->toContain('tiempo de espera');
});

it('does not send a reminder after the appointment has been cancelled', function () {
    Http::preventStrayRequests();

    $barbero = User::factory()->create(['role' => 'barbero']);
    $cliente = Cliente::create([
        'nombre' => 'Ana Pérez',
        'telefono' => '59170000001',
    ]);
    $cita = Cita::create([
        'barbero_id' => $barbero->id,
        'cliente_id' => $cliente->id,
        'fecha_cita' => '2026-03-11',
        'hora_inicio' => '09:30:00',
        'hora_fin' => '10:00:00',
        'precio_total' => 30,
        'estado' => 'cancelada',
        'whatsapp_opt_in' => true,
    ]);

    (new SendWhatsAppReminderJob($cita))->handle(app(WhatsAppService::class));

    Http::assertNothingSent();
    expect($cita->fresh()->recordatorio_enviado_at)->toBeNull();
});
