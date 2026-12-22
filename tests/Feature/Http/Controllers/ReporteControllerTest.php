<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\DetalleCita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

it('compares filtered report metrics with the equivalent previous period', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $admin = User::factory()->create(['role' => 'admin']);
    $barber = User::factory()->create(['role' => 'barbero']);
    $otherBarber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create(['nombre' => 'Cliente frecuente', 'telefono' => '70000001']);
    $otherClient = Cliente::create(['nombre' => 'Cliente nuevo', 'telefono' => '70000002']);
    $service = Servicio::create([
        'nombre' => 'Corte',
        'duracion_minutos' => 30,
        'precio' => 70,
        'activo' => true,
    ]);
    $additionalService = Servicio::create([
        'nombre' => 'Barba',
        'duracion_minutos' => 20,
        'precio' => 30,
        'activo' => true,
    ]);

    $createAppointment = function (
        string $date,
        string $status,
        Cliente $assignedClient,
        float $total,
        array $details,
        ?User $assignedBarber = null,
    ) use ($barber): Cita {
        $appointment = Cita::create([
            'barbero_id' => ($assignedBarber ?? $barber)->id,
            'cliente_id' => $assignedClient->id,
            'fecha_cita' => $date,
            'hora_inicio' => '10:00:00',
            'hora_fin' => '10:30:00',
            'precio_total' => $total,
            'estado' => $status,
        ]);

        foreach ($details as [$assignedService, $price]) {
            DetalleCita::create([
                'cita_id' => $appointment->id,
                'servicio_id' => $assignedService->id,
                'precio_cobrado' => $price,
                'duracion_minutos' => $assignedService->duracion_minutos,
            ]);
        }

        return $appointment;
    };

    $createAppointment('2026-04-05', 'completada', $client, 60, [[$service, 60]]);
    $createAppointment('2026-04-06', 'cancelada', $client, 30, [[$service, 30]]);
    $createAppointment('2026-04-07', 'confirmada', $otherClient, 20, [[$service, 20]]);
    $createAppointment('2026-04-10', 'completada', $client, 100, [[$service, 70], [$additionalService, 30]]);
    $createAppointment(
        '2026-04-11',
        'completada',
        $client,
        120,
        [[$service, 80], [$additionalService, 40]],
    );
    $createAppointment('2026-04-12', 'confirmada', $otherClient, 60, [[$service, 50]]);
    $createAppointment('2026-04-13', 'cancelada', $otherClient, 50, [[$service, 50]]);
    $createAppointment(
        '2026-04-10',
        'completada',
        $client,
        900,
        [[$service, 900]],
        assignedBarber: $otherBarber,
    );
    $this->actingAs($admin)
        ->get(route('admin.reportes.index', [
            'period' => 'custom',
            'start_date' => '2026-04-08',
            'end_date' => '2026-04-14',
            'barbero_id' => $barber->id,
            'servicio_id' => $service->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reportes/Index')
            ->where('report.summary.revenue.actual', 150)
            ->where('report.summary.revenue.projected', 50)
            ->where('report.summary.revenue.previous_actual', 60)
            ->where('report.summary.revenue.previous_projected', 20)
            ->where('report.summary.revenue.change_percent', 150)
            ->where('report.summary.revenue.projected_change_percent', 150)
            ->where('report.summary.average_ticket.value', 75)
            ->where('report.summary.average_ticket.change_percent', 25)
            ->where('report.summary.attendance.rate', 66.7)
            ->where('report.summary.attendance.cancellation_rate', 33.3)
            ->where('report.summary.retention.returning_clients', 1)
            ->where('report.summary.retention.rate', 100)
            ->where('report.trend.grouping', 'daily')
            ->has('report.trend.points', 7)
            ->where('report.services.0.name', 'Corte')
            ->where('report.services.0.visits', 2)
            ->where('report.services.0.revenue', 150)
            ->where('report.services.0.revenue_percent', 100)
            ->where('report.barbers.0.id', $barber->id)
            ->where('report.barbers.0.completed', 2)
            ->where('report.barbers.0.revenue', 150)
            ->where('report.barbers.0.average_ticket', 75)
            ->where('report.barbers.0.cancellation_rate', 33.3)
            ->where('report.demand.total', 4)
            ->where('report.top_clients.0.name', 'Cliente frecuente')
            ->where('report.top_clients.0.visits', 2)
            ->where('report.top_clients.0.total_spent', 150)
            ->etc(),
        );
});

it('exports the filtered report as safe CSV and provides an escaped print view', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $admin = User::factory()->create(['role' => 'admin']);
    $barber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create([
        'nombre' => '= <img src=x onerror=alert(1)>',
        'telefono' => '+1+1',
    ]);
    Cita::create([
        'barbero_id' => $barber->id,
        'cliente_id' => $client->id,
        'fecha_cita' => '2026-04-15 00:00:00',
        'hora_inicio' => '10:00:00',
        'hora_fin' => '10:30:00',
        'precio_total' => 45,
        'estado' => 'completada',
    ]);
    $filters = [
        'period' => 'custom',
        'start_date' => '2026-04-15',
        'end_date' => '2026-04-15',
    ];
    $csvResponse = $this->actingAs($admin)
        ->get(route('admin.reportes.csv', $filters))
        ->assertOk()
        ->assertDownload('reporte-barber-club-2026-04-15.csv')
        ->assertStreamed();
    $csv = $csvResponse->streamedContent();

    expect($csv)
        ->toContain('Reporte de Barber Club')
        ->toContain("'= <img src=x onerror=alert(1)>")
        ->toContain("'+1+1");

    $this->get(route('admin.reportes.print', $filters))
        ->assertOk()
        ->assertViewIs('reportes.print')
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});

it('renders useful empty states when the selected range has no appointments', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.reportes.index', [
            'period' => 'custom',
            'start_date' => '2026-04-10',
            'end_date' => '2026-04-11',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reportes/Index')
            ->where('report.summary.revenue.actual', 0)
            ->where('report.summary.average_ticket.value', null)
            ->where('report.summary.attendance.rate', null)
            ->where('report.summary.retention.rate', null)
            ->where('report.demand.total', 0)
            ->has('report.trend.points', 2)
            ->has('report.services', 0)
            ->has('report.top_clients', 0)
            ->etc(),
        );
});

it('redirects guests from the admin reports section', function () {
    $this->get(route('admin.reportes.index'))
        ->assertRedirect(route('login'));
});

it('forbids barbers from accessing admin reports', function () {
    $barber = User::factory()->create(['role' => 'barbero']);

    $this->actingAs($barber)
        ->get(route('admin.reportes.index'))
        ->assertForbidden();
});

it('rejects reversed custom date ranges with a field error', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->getJson(route('admin.reportes.index', [
            'period' => 'custom',
            'start_date' => '2026-04-15',
            'end_date' => '2026-04-01',
        ]))
        ->assertUnprocessable()
        ->assertInvalid(['end_date' => 'after or equal']);
});
