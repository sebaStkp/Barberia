<?php

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\DetalleCita;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Illuminate\Support\Carbon;

it('compares calendar periods and counts only completed appointments as income', function () {
    $this->travelTo(Carbon::parse('2026-04-15 12:00:00', 'America/La_Paz'));

    $barber = User::factory()->create(['role' => 'barbero']);
    $otherBarber = User::factory()->create(['role' => 'barbero']);
    $client = Cliente::create(['nombre' => 'Cliente', 'telefono' => '70000001']);
    $service = Servicio::create([
        'nombre' => 'Corte',
        'duracion_minutos' => 30,
        'precio' => 99,
        'activo' => true,
    ]);

    $createAppointment = function (
        User $assignedBarber,
        string $date,
        string $status,
        float $price,
    ) use ($client): Cita {
        return Cita::create([
            'barbero_id' => $assignedBarber->id,
            'cliente_id' => $client->id,
            'fecha_cita' => $date,
            'hora_inicio' => '10:00:00',
            'hora_fin' => '10:30:00',
            'precio_total' => $price,
            'estado' => $status,
        ]);
    };

    $completedToday = $createAppointment($barber, '2026-04-15', 'completada', 100);
    $confirmedToday = $createAppointment($barber, '2026-04-15', 'confirmada', 80);
    $createAppointment($barber, '2026-04-15', 'confirmada', 20);
    $createAppointment($barber, '2026-04-15', 'cancelada', 50);
    $createAppointment($barber, '2026-04-15', 'no_asistio', 40);
    $createAppointment($barber, '2026-04-14', 'completada', 50);
    $createAppointment($barber, '2026-04-07', 'completada', 40);
    $createAppointment($barber, '2026-03-15', 'completada', 30);
    $createAppointment($barber, '2026-03-31', 'completada', 10);
    $createAppointment($otherBarber, '2026-04-15', 'completada', 900);
    DetalleCita::create([
        'cita_id' => $completedToday->id,
        'servicio_id' => $service->id,
        'precio_cobrado' => 35,
        'duracion_minutos' => 30,
    ]);

    $metrics = app(DashboardMetricsService::class)->forBarber($barber);

    expect($metrics['income_periods']['today'])->toBe([
        'current' => 100.0,
        'previous' => 50.0,
        'change_percent' => 100.0,
    ])
        ->and($metrics['income_periods']['week'])->toBe([
            'current' => 150.0,
            'previous' => 40.0,
            'change_percent' => 275.0,
        ])
        ->and($metrics['income_periods']['month'])->toBe([
            'current' => 190.0,
            'previous' => 40.0,
            'change_percent' => 375.0,
        ])
        ->and($metrics['estimated_income_periods']['today'])->toBe(100.0)
        ->and($metrics['appointment_counts_month'])->toMatchArray([
            'completed' => 3,
            'confirmed' => 2,
            'cancelled' => 1,
            'no_show' => 1,
            'resolved' => 5,
        ])
        ->and($metrics['upcoming_appointment'])->toBeNull()
        ->and($metrics['average_ticket_month'])->toBe(63.33)
        ->and($metrics['cancellation_rate_month'])->toBe(20.0)
        ->and($metrics['no_show_rate_month'])->toBe(20.0)
        ->and($metrics['customers_month'])->toBe(['new' => 0, 'returning' => 1])
        ->and($metrics['top_services_month'][0])->toMatchArray([
            'id' => $service->id,
            'name' => 'Corte',
            'appointments_count' => 1,
            'revenue' => 35.0,
        ])
        ->and($metrics['income_last_six_months'])->toHaveCount(6)
        ->and($metrics['income_last_six_months'][4])->toBe([
            'month' => '2026-03',
            'income' => 40.0,
        ])
        ->and($metrics['income_last_six_months'][5])->toBe([
            'month' => '2026-04',
            'income' => 190.0,
        ]);

    $emptyBarberMetrics = app(DashboardMetricsService::class)->forBarber(
        User::factory()->create(['role' => 'barbero']),
    );

    expect($emptyBarberMetrics['average_ticket_month'])->toBeNull()
        ->and($emptyBarberMetrics['cancellation_rate_month'])->toBeNull()
        ->and($emptyBarberMetrics['income_periods']['today']['change_percent'])->toBeNull();
});
