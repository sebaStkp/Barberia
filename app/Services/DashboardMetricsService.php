<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function forBarber(User $barber): array
    {
        return $this->metrics($barber->id, $barber->id, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function forBarbershop(?int $todayBarberId = null): array
    {
        return [
            ...$this->metrics(null, $todayBarberId, false),
            'barber_ranking' => $this->barberRanking(),
            'alerts' => $this->barberAlerts(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function metrics(?int $barberId, ?int $todayBarberId, bool $includeNextAppointment): array
    {
        $now = now(config('app.timezone'))->toImmutable();
        $incomePeriods = $this->incomePeriods($barberId, $now);
        $estimatedIncomePeriods = $this->estimatedIncomePeriods($barberId, $now);
        $month = $now->startOfMonth();
        $monthEnd = $now->endOfMonth();
        $appointmentCounts = $this->appointmentCounts($barberId, $month, $monthEnd);
        $resolvedAppointments = $appointmentCounts['completed']
            + $appointmentCounts['cancelled']
            + $appointmentCounts['no_show'];
        $appointmentCounts['resolved'] = $resolvedAppointments;

        return [
            'income_periods' => $incomePeriods,
            'estimated_income_periods' => $estimatedIncomePeriods,
            'appointments_today' => $this->appointmentsToday($todayBarberId, $now),
            'upcoming_appointment' => $includeNextAppointment
                ? $this->upcomingAppointment($barberId, $now)
                : null,
            'appointment_counts_month' => $appointmentCounts,
            'cancellation_rate_month' => $resolvedAppointments > 0
                ? round($appointmentCounts['cancelled'] / $resolvedAppointments * 100, 1)
                : null,
            'no_show_rate_month' => $resolvedAppointments > 0
                ? round($appointmentCounts['no_show'] / $resolvedAppointments * 100, 1)
                : null,
            'average_ticket_month' => $appointmentCounts['completed'] > 0
                ? round($incomePeriods['month']['current'] / $appointmentCounts['completed'], 2)
                : null,
            'top_services_month' => $this->topServices($barberId, $month, $monthEnd),
            'income_last_six_months' => $this->incomeLastSixMonths($barberId, $now),
            'demand_month' => $this->demand($barberId, $month, $monthEnd),
            'customers_month' => $this->customerCounts($barberId, $month, $monthEnd),
        ];
    }

    /**
     * @return array<string, array{current: float, previous: float, change_percent: ?float}>
     */
    private function incomePeriods(?int $barberId, CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $yesterday = $today->subDay();
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY);
        $previousWeekStart = $weekStart->subWeek();
        $monthStart = $now->startOfMonth();
        $previousMonthStart = $monthStart->subMonth()->startOfMonth();

        $periods = [
            'today' => [$today, $today, $yesterday, $yesterday],
            'week' => [
                $weekStart,
                $weekStart->endOfWeek(CarbonImmutable::SUNDAY),
                $previousWeekStart,
                $previousWeekStart->endOfWeek(CarbonImmutable::SUNDAY),
            ],
            'month' => [
                $monthStart,
                $now->endOfMonth(),
                $previousMonthStart,
                $previousMonthStart->endOfMonth(),
            ],
        ];
        $results = [];

        foreach ($periods as $name => [$currentStart, $currentEnd, $previousStart, $previousEnd]) {
            $current = $this->sumAppointments($barberId, $currentStart, $currentEnd, ['completada']);
            $previous = $this->sumAppointments($barberId, $previousStart, $previousEnd, ['completada']);

            $results[$name] = [
                'current' => $current,
                'previous' => $previous,
                'change_percent' => $previous > 0
                    ? round(($current - $previous) / $previous * 100, 1)
                    : null,
            ];
        }

        return $results;
    }

    /**
     * @return array<string, float>
     */
    private function estimatedIncomePeriods(?int $barberId, CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $yesterday = $today->subDay();
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY);
        $previousWeekStart = $weekStart->subWeek();
        $monthStart = $now->startOfMonth();
        $previousMonthStart = $monthStart->subMonth()->startOfMonth();
        $periods = [
            'today' => [$today, $today],
            'week' => [$weekStart, $weekStart->endOfWeek(CarbonImmutable::SUNDAY)],
            'month' => [$monthStart, $now->endOfMonth()],
        ];
        $results = [];

        foreach ($periods as $name => [$start, $end]) {
            $results[$name] = $this->sumAppointments($barberId, $start, $end, ['confirmada']);
        }

        $results['previous_today'] = $this->sumAppointments($barberId, $yesterday, $yesterday, ['confirmada']);
        $results['previous_week'] = $this->sumAppointments(
            $barberId,
            $previousWeekStart,
            $previousWeekStart->endOfWeek(CarbonImmutable::SUNDAY),
            ['confirmada'],
        );
        $results['previous_month'] = $this->sumAppointments(
            $barberId,
            $previousMonthStart,
            $previousMonthStart->endOfMonth(),
            ['confirmada'],
        );

        return $results;
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function sumAppointments(
        ?int $barberId,
        CarbonImmutable $start,
        CarbonImmutable $end,
        array $statuses,
    ): float {
        $query = DB::table('citas')
            ->whereIn('estado', $statuses)
            ->whereNull('deleted_at')
            ->whereDate('fecha_cita', '>=', $start->toDateString())
            ->whereDate('fecha_cita', '<=', $end->toDateString());

        if ($barberId !== null) {
            $query->where('barbero_id', $barberId);
        }

        return round((float) $query->sum('precio_total'), 2);
    }

    /**
     * @return array{completed: int, confirmed: int, cancelled: int, no_show: int, resolved: int}
     */
    private function appointmentCounts(?int $barberId, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $query = DB::table('citas')
            ->whereNull('deleted_at')
            ->whereDate('fecha_cita', '>=', $start->toDateString())
            ->whereDate('fecha_cita', '<=', $end->toDateString());

        if ($barberId !== null) {
            $query->where('barbero_id', $barberId);
        }

        $counts = $query
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) AS completed', ['completada'])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) AS confirmed', ['confirmada'])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) AS cancelled', ['cancelada'])
            ->selectRaw('SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END) AS no_show', ['no_asistio'])
            ->first();

        $completed = (int) ($counts->completed ?? 0);
        $cancelled = (int) ($counts->cancelled ?? 0);
        $noShow = (int) ($counts->no_show ?? 0);

        return [
            'completed' => $completed,
            'confirmed' => (int) ($counts->confirmed ?? 0),
            'cancelled' => $cancelled,
            'no_show' => $noShow,
            'resolved' => $completed + $cancelled + $noShow,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function appointmentsToday(?int $barberId, CarbonImmutable $now): array
    {
        return $this->appointmentQuery($barberId)
            ->with([
                'cliente:id,nombre,telefono',
                'barbero:id,name',
                'detalles:id,cita_id,servicio_id,precio_cobrado,duracion_minutos',
                'detalles.servicio:id,nombre',
            ])
            ->whereDate('fecha_cita', $now->toDateString())
            ->orderBy('hora_inicio')
            ->get()
            ->map(fn (Cita $appointment) => $this->formatAppointment($appointment))
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function upcomingAppointment(?int $barberId, CarbonImmutable $now): ?array
    {
        $appointment = $this->appointmentQuery($barberId)
            ->with([
                'cliente:id,nombre,telefono',
                'barbero:id,name',
                'detalles:id,cita_id,servicio_id,precio_cobrado,duracion_minutos',
                'detalles.servicio:id,nombre',
            ])
            ->where('estado', 'confirmada')
            ->where(function (Builder $query) use ($now): void {
                $query->whereDate('fecha_cita', '>', $now->toDateString())
                    ->orWhere(function (Builder $todayQuery) use ($now): void {
                        $todayQuery->whereDate('fecha_cita', $now->toDateString())
                            ->where('hora_inicio', '>=', $now->format('H:i:s'));
                    });
            })
            ->orderBy('fecha_cita')
            ->orderBy('hora_inicio')
            ->first();

        return $appointment ? $this->formatAppointment($appointment) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAppointment(Cita $appointment): array
    {
        return [
            'id' => $appointment->id,
            'date' => $appointment->fecha_cita->toDateString(),
            'start_time' => substr((string) $appointment->hora_inicio, 0, 5),
            'end_time' => substr((string) $appointment->hora_fin, 0, 5),
            'status' => $appointment->estado,
            'total' => (float) $appointment->precio_total,
            'client' => [
                'name' => $appointment->cliente?->nombre ?? 'Cliente',
                'phone' => $appointment->cliente?->telefono,
                'whatsapp_phone' => $appointment->cliente
                    ? PhoneNumberNormalizer::normalize((string) $appointment->cliente->telefono)
                    : null,
            ],
            'barber' => $appointment->barbero?->name,
            'services' => $appointment->detalles
                ->map(fn ($detail) => [
                    'name' => $detail->servicio?->nombre ?? 'Servicio',
                    'price' => (float) $detail->precio_cobrado,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function topServices(?int $barberId, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $query = DB::table('detalle_cita')
            ->join('citas', 'citas.id', '=', 'detalle_cita.cita_id')
            ->leftJoin('servicios', 'servicios.id', '=', 'detalle_cita.servicio_id')
            ->where('citas.estado', 'completada')
            ->whereNull('citas.deleted_at')
            ->whereDate('citas.fecha_cita', '>=', $start->toDateString())
            ->whereDate('citas.fecha_cita', '<=', $end->toDateString());

        if ($barberId !== null) {
            $query->where('citas.barbero_id', $barberId);
        }

        return $query
            ->select('detalle_cita.servicio_id')
            ->selectRaw("COALESCE(servicios.nombre, 'Servicio eliminado') AS name")
            ->selectRaw('COUNT(*) AS appointments_count')
            ->selectRaw('SUM(detalle_cita.precio_cobrado) AS revenue')
            ->groupBy('detalle_cita.servicio_id', 'servicios.nombre')
            ->orderByDesc('appointments_count')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (object $service) => [
                'id' => $service->servicio_id,
                'name' => $service->name,
                'appointments_count' => (int) $service->appointments_count,
                'revenue' => round((float) $service->revenue, 2),
            ])
            ->all();
    }

    /**
     * @return array<int, array{month: string, income: float}>
     */
    private function incomeLastSixMonths(?int $barberId, CarbonImmutable $now): array
    {
        $firstMonth = $now->startOfMonth()->subMonths(5);
        $months = [];

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $firstMonth->addMonths($offset);
            $months[] = [
                'month' => $month->format('Y-m'),
                'income' => $this->sumAppointments(
                    $barberId,
                    $month->startOfMonth(),
                    $month->endOfMonth(),
                    ['completada'],
                ),
            ];
        }

        return $months;
    }

    /**
     * @return array{hours: array<int, array{hour: string, count: int}>, days: array<int, array{day: string, count: int}>}
     */
    private function demand(?int $barberId, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $baseQuery = $this->appointmentQuery($barberId)
            ->whereDate('fecha_cita', '>=', $start->toDateString())
            ->whereDate('fecha_cita', '<=', $end->toDateString())
            ->whereIn('estado', ['completada', 'confirmada']);

        $hours = (clone $baseQuery)
            ->select('hora_inicio')
            ->selectRaw('COUNT(*) AS appointments_count')
            ->groupBy('hora_inicio')
            ->orderByDesc('appointments_count')
            ->orderBy('hora_inicio')
            ->limit(5)
            ->get()
            ->map(fn (object $row) => [
                'hour' => substr((string) $row->hora_inicio, 0, 5),
                'count' => (int) $row->appointments_count,
            ])
            ->all();

        $dayCounts = array_fill(0, 7, 0);
        $dayRows = (clone $baseQuery)
            ->select('fecha_cita')
            ->selectRaw('COUNT(*) AS appointments_count')
            ->groupBy('fecha_cita')
            ->get();

        foreach ($dayRows as $row) {
            $dayIndex = CarbonImmutable::parse((string) $row->fecha_cita)->dayOfWeek;
            $dayCounts[$dayIndex] += (int) $row->appointments_count;
        }

        $dayNames = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        return [
            'hours' => $hours,
            'days' => array_map(
                fn (int $index, int $count) => ['day' => $dayNames[$index], 'count' => $count],
                array_keys($dayCounts),
                array_values($dayCounts),
            ),
        ];
    }

    /**
     * @return array{new: int, returning: int}
     */
    private function customerCounts(?int $barberId, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $query = DB::table('clientes')
            ->join('citas', 'citas.cliente_id', '=', 'clientes.id')
            ->whereNull('citas.deleted_at')
            ->whereNull('clientes.deleted_at')
            ->where('citas.estado', 'completada')
            ->where('citas.fecha_cita', '<', $end->addDay()->toDateString())
            ->select('clientes.telefono')
            ->selectRaw('MIN(citas.fecha_cita) AS first_appointment')
            ->selectRaw(
                'MIN(CASE WHEN citas.fecha_cita >= ? AND citas.fecha_cita < ? THEN citas.fecha_cita END) AS month_appointment',
                [$start->toDateString(), $end->addDay()->toDateString()],
            )
            ->groupBy('clientes.telefono');

        if ($barberId !== null) {
            $query->where('citas.barbero_id', $barberId);
        }

        $rows = $query->get();
        $appointmentsByPhone = [];

        foreach ($rows as $row) {
            $phone = PhoneNumberNormalizer::normalize((string) $row->telefono);

            if ($phone === null) {
                continue;
            }

            if ($row->month_appointment === null) {
                continue;
            }

            $appointmentsByPhone[$phone] = isset($appointmentsByPhone[$phone])
                ? min($appointmentsByPhone[$phone], substr((string) $row->first_appointment, 0, 10))
                : substr((string) $row->first_appointment, 0, 10);
        }

        $newCustomers = 0;
        $returningCustomers = 0;
        $monthStart = $start->toDateString();
        $monthEnd = $end->toDateString();

        foreach ($appointmentsByPhone as $firstAppointment) {
            if ($firstAppointment >= $monthStart && $firstAppointment <= $monthEnd) {
                $newCustomers++;
            } elseif ($firstAppointment < $monthStart) {
                $returningCustomers++;
            }
        }

        return ['new' => $newCustomers, 'returning' => $returningCustomers];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function barberRanking(): array
    {
        $now = now(config('app.timezone'))->toImmutable();
        $monthStart = $now->startOfMonth();
        $monthEnd = $now->endOfMonth();
        $query = DB::table('users')
            ->leftJoin('citas', function (JoinClause $join) use ($monthStart, $monthEnd): void {
                $join->on('citas.barbero_id', '=', 'users.id')
                    ->whereNull('citas.deleted_at')
                    ->whereDate('citas.fecha_cita', '>=', $monthStart->toDateString())
                    ->whereDate('citas.fecha_cita', '<=', $monthEnd->toDateString());
            })
            ->whereIn('users.role', ['admin', 'barbero'])
            ->select('users.id', 'users.name')
            ->selectRaw('SUM(CASE WHEN citas.estado = ? THEN citas.precio_total ELSE 0 END) AS income', ['completada'])
            ->selectRaw('SUM(CASE WHEN citas.estado = ? THEN 1 ELSE 0 END) AS completed_appointments', ['completada'])
            ->groupBy('users.id', 'users.name')
            ->get()
            ->map(function (object $barber): array {
                $income = round((float) $barber->income, 2);
                $completedAppointments = (int) $barber->completed_appointments;

                return [
                    'id' => $barber->id,
                    'name' => $barber->name,
                    'income' => $income,
                    'completed_appointments' => $completedAppointments,
                    'average_ticket' => $completedAppointments > 0
                        ? round($income / $completedAppointments, 2)
                        : null,
                ];
            })
            ->all();

        usort($query, fn (array $first, array $second) => $second['income'] <=> $first['income']);

        return $query;
    }

    /**
     * @return array{without_schedule: array<int, array{id: int, name: string}>, without_services: array<int, array{id: int, name: string}>}
     */
    private function barberAlerts(): array
    {
        $activeBarbers = User::query()
            ->whereIn('role', ['admin', 'barbero'])
            ->where('activo', true);

        $withoutSchedule = (clone $activeBarbers)
            ->whereDoesntHave('horariosAtencion')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $barber) => ['id' => $barber->id, 'name' => $barber->name])
            ->all();

        $withoutServices = (clone $activeBarbers)
            ->whereDoesntHave('servicios', fn (Builder $query) => $query->where('servicios.activo', true))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $barber) => ['id' => $barber->id, 'name' => $barber->name])
            ->all();

        return [
            'without_schedule' => $withoutSchedule,
            'without_services' => $withoutServices,
        ];
    }

    private function appointmentQuery(?int $barberId): Builder
    {
        $query = Cita::query();

        if ($barberId !== null) {
            $query->where('barbero_id', $barberId);
        }

        return $query;
    }
}
