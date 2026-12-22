<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class ReporteService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function build(array $input): array
    {
        $filters = $this->resolveFilters($input);
        $start = CarbonImmutable::parse($filters['start_date'], config('app.timezone'));
        $end = CarbonImmutable::parse($filters['end_date'], config('app.timezone'));
        $days = (int) $start->diffInDays($end);
        [$previousStart, $previousEnd] = $this->previousRange($filters, $start, $end);
        $previousRange = [
            'start_date' => $previousStart->toDateString(),
            'end_date' => $previousEnd->toDateString(),
        ];

        $current = $this->totals($filters, $start, $end);
        $previous = $this->totals($filters, $previousStart, $previousEnd);
        $currentCustomers = $this->customerStats($filters, $start, $end);
        $previousCustomers = $this->customerStats($filters, $previousStart, $previousEnd);

        $currentResolved = $current['completed_count'] + $current['cancelled_count'] + $current['no_show_count'];
        $previousResolved = $previous['completed_count'] + $previous['cancelled_count'] + $previous['no_show_count'];
        $currentAttendance = $this->rate($current['completed_count'], $currentResolved);
        $previousAttendance = $this->rate($previous['completed_count'], $previousResolved);

        return [
            'filters' => $filters,
            'period_label' => $this->periodLabel($filters['period']),
            'previous_range' => $previousRange,
            'summary' => [
                'revenue' => [
                    'actual' => $current['actual_income'],
                    'projected' => $current['projected_income'],
                    'previous_actual' => $previous['actual_income'],
                    'previous_projected' => $previous['projected_income'],
                    'change_percent' => $this->changePercent(
                        $current['actual_income'],
                        $previous['actual_income'],
                    ),
                    'projected_change_percent' => $this->changePercent(
                        $current['projected_income'],
                        $previous['projected_income'],
                    ),
                ],
                'average_ticket' => [
                    'value' => $current['completed_count'] > 0
                        ? round($current['actual_income'] / $current['completed_count'], 2)
                        : null,
                    'previous_value' => $previous['completed_count'] > 0
                        ? round($previous['actual_income'] / $previous['completed_count'], 2)
                        : null,
                    'change_percent' => $this->changePercent(
                        $current['completed_count'] > 0
                            ? $current['actual_income'] / $current['completed_count']
                            : null,
                        $previous['completed_count'] > 0
                            ? $previous['actual_income'] / $previous['completed_count']
                            : null,
                    ),
                ],
                'attendance' => [
                    'rate' => $currentAttendance,
                    'previous_rate' => $previousAttendance,
                    'change_percent' => $this->changePercent($currentAttendance, $previousAttendance),
                    'cancellation_rate' => $this->rate($current['cancelled_count'], $currentResolved),
                    'no_show_rate' => $this->rate($current['no_show_count'], $currentResolved),
                    'completed_count' => $current['completed_count'],
                    'confirmed_count' => $current['confirmed_count'],
                    'cancelled_count' => $current['cancelled_count'],
                    'no_show_count' => $current['no_show_count'],
                ],
                'retention' => [
                    'rate' => $currentCustomers['rate'],
                    'previous_rate' => $previousCustomers['rate'],
                    'change_percent' => $this->changePercent(
                        $currentCustomers['rate'],
                        $previousCustomers['rate'],
                    ),
                    'returning_clients' => $currentCustomers['returning'],
                    'new_clients' => $currentCustomers['new'],
                    'total_clients' => $currentCustomers['total'],
                ],
            ],
            'trend' => [
                'grouping' => $days > 31 ? 'weekly' : 'daily',
                'points' => $this->trend($filters, $start, $end),
            ],
            'services' => $this->servicePerformance(
                $filters,
                $start,
                $end,
                $current['actual_income'],
            ),
            'barbers' => $this->barberPerformance($filters, $start, $end),
            'demand' => $this->demand($filters, $start, $end),
            'top_clients' => $this->topClients($filters, $start, $end),
        ];
    }

    /**
     * @return array{
     *     barbers: array<int, array{id: int, name: string}>,
     *     services: array<int, array{id: int, name: string}>
     * }
     */
    public function filterOptions(): array
    {
        return [
            'barbers' => DB::table('users')
                ->whereIn('role', ['admin', 'barbero'])
                ->where('activo', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (object $barber): array => [
                    'id' => (int) $barber->id,
                    'name' => $barber->name,
                ])
                ->all(),
            'services' => DB::table('servicios')
                ->where('activo', true)
                ->whereNull('deleted_at')
                ->orderBy('nombre')
                ->get(['id', 'nombre'])
                ->map(fn (object $service): array => [
                    'id' => (int) $service->id,
                    'name' => $service->nombre,
                ])
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{period: string, start_date: string, end_date: string, barbero_id: ?int, servicio_id: ?int}
     */
    private function resolveFilters(array $input): array
    {
        $period = $input['period'] ?? 'this_month';
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();

        [$start, $end] = match ($period) {
            'today' => [$today, $today],
            'this_week' => [
                $today->startOfWeek(CarbonImmutable::MONDAY),
                $today->endOfWeek(CarbonImmutable::SUNDAY),
            ],
            'last_month' => [
                $today->startOfMonth()->subMonth()->startOfMonth(),
                $today->startOfMonth()->subMonth()->endOfMonth(),
            ],
            'last_3_months' => [$today->subMonths(3), $today],
            'custom' => [
                CarbonImmutable::parse($input['start_date'], config('app.timezone')),
                CarbonImmutable::parse($input['end_date'], config('app.timezone')),
            ],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };

        return [
            'period' => $period,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'barbero_id' => isset($input['barbero_id']) ? (int) $input['barbero_id'] : null,
            'servicio_id' => isset($input['servicio_id']) ? (int) $input['servicio_id'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float>
     */
    private function totals(array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $query = $this->appointmentsQuery($filters)
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));
        $amount = $this->joinSelectedService($query, $filters)
            ? 'report_detail.precio_cobrado'
            : 'citas.precio_total';

        $totals = $query
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS completed_count',
                ['completada'],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS confirmed_count',
                ['confirmada'],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS cancelled_count',
                ['cancelada'],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS no_show_count',
                ['no_asistio'],
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN citas.estado = ? THEN {$amount} ELSE 0 END), 0) AS actual_income",
                ['completada'],
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN citas.estado = ? THEN {$amount} ELSE 0 END), 0) AS projected_income",
                ['confirmada'],
            )
            ->first();

        return [
            'completed_count' => (int) $totals->completed_count,
            'confirmed_count' => (int) $totals->confirmed_count,
            'cancelled_count' => (int) $totals->cancelled_count,
            'no_show_count' => (int) $totals->no_show_count,
            'actual_income' => round((float) $totals->actual_income, 2),
            'projected_income' => round((float) $totals->projected_income, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{date: string, appointments: int, actual_income: float, projected_income: float}>
     */
    private function trend(array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $weekly = $start->diffInDays($end) > 31;
        $points = [];
        $cursor = $weekly ? $start->startOfWeek(CarbonImmutable::MONDAY) : $start;

        while ($cursor <= $end) {
            $points[$cursor->toDateString()] = [
                'date' => $cursor->toDateString(),
                'appointments' => 0,
                'actual_income' => 0.0,
                'projected_income' => 0.0,
            ];
            $cursor = $weekly ? $cursor->addWeek() : $cursor->addDay();
        }

        $query = $this->appointmentsQuery($filters)
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));
        $amount = $this->joinSelectedService($query, $filters)
            ? 'report_detail.precio_cobrado'
            : 'citas.precio_total';

        $rows = $query
            ->select('citas.fecha_cita', 'citas.estado')
            ->selectRaw('COUNT(DISTINCT citas.id) AS appointment_count')
            ->selectRaw("COALESCE(SUM({$amount}), 0) AS revenue")
            ->groupBy('citas.fecha_cita', 'citas.estado')
            ->get();

        foreach ($rows as $row) {
            $appointmentDate = CarbonImmutable::parse((string) $row->fecha_cita, config('app.timezone'));
            $periodDate = $weekly
                ? $appointmentDate->startOfWeek(CarbonImmutable::MONDAY)
                : $appointmentDate;
            $key = $periodDate->toDateString();

            if (! isset($points[$key])) {
                continue;
            }

            $points[$key]['appointments'] += (int) $row->appointment_count;

            if ($row->estado === 'completada') {
                $points[$key]['actual_income'] += (float) $row->revenue;
            } elseif ($row->estado === 'confirmada') {
                $points[$key]['projected_income'] += (float) $row->revenue;
            }
        }

        return array_values(array_map(
            fn (array $point): array => [
                ...$point,
                'actual_income' => round($point['actual_income'], 2),
                'projected_income' => round($point['projected_income'], 2),
            ],
            $points,
        ));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{id: int|null, name: string, visits: int, revenue: float, revenue_percent: float}>
     */
    private function servicePerformance(
        array $filters,
        CarbonImmutable $start,
        CarbonImmutable $end,
        float $totalIncome,
    ): array {
        $query = DB::table('detalle_cita')
            ->join('citas', 'citas.id', '=', 'detalle_cita.cita_id')
            ->leftJoin('servicios', 'servicios.id', '=', 'detalle_cita.servicio_id')
            ->whereNull('citas.deleted_at')
            ->where('citas.estado', 'completada')
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));

        if ($filters['barbero_id'] !== null) {
            $query->where('citas.barbero_id', $filters['barbero_id']);
        }

        if ($filters['servicio_id'] !== null) {
            $query->where('detalle_cita.servicio_id', $filters['servicio_id']);
        }

        return $query
            ->select('detalle_cita.servicio_id')
            ->selectRaw("COALESCE(servicios.nombre, 'Servicio eliminado') AS name")
            ->selectRaw('COUNT(DISTINCT citas.id) AS visits')
            ->selectRaw('COALESCE(SUM(detalle_cita.precio_cobrado), 0) AS revenue')
            ->groupBy('detalle_cita.servicio_id', 'servicios.nombre')
            ->orderByDesc('visits')
            ->orderByDesc('revenue')
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (object $service): array => [
                'id' => (int) $service->servicio_id,
                'name' => $service->name,
                'visits' => (int) $service->visits,
                'revenue' => round((float) $service->revenue, 2),
                'revenue_percent' => $totalIncome > 0
                    ? round((float) $service->revenue / $totalIncome * 100, 1)
                    : 0.0,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, int|float|string|null>>
     */
    private function barberPerformance(
        array $filters,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): array {
        $appointments = $this->appointmentsQuery($filters)
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));
        $amount = $this->joinSelectedService($appointments, $filters)
            ? 'report_detail.precio_cobrado'
            : 'citas.precio_total';

        $stats = $appointments
            ->select('citas.barbero_id')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS completed_count',
                ['completada'],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS cancelled_count',
                ['cancelada'],
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN citas.estado = ? THEN citas.id END) AS no_show_count',
                ['no_asistio'],
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN citas.estado = ? THEN {$amount} ELSE 0 END), 0) AS revenue",
                ['completada'],
            )
            ->groupBy('citas.barbero_id');

        $barbers = DB::table('users')
            ->leftJoinSub($stats, 'report_stats', function (JoinClause $join): void {
                $join->on('report_stats.barbero_id', '=', 'users.id');
            })
            ->whereIn('users.role', ['admin', 'barbero'])
            ->where('users.activo', true)
            ->when(
                $filters['barbero_id'] !== null,
                fn (Builder $query) => $query->where('users.id', $filters['barbero_id']),
            )
            ->select('users.id', 'users.name')
            ->selectRaw('COALESCE(report_stats.completed_count, 0) AS completed_count')
            ->selectRaw('COALESCE(report_stats.cancelled_count, 0) AS cancelled_count')
            ->selectRaw('COALESCE(report_stats.no_show_count, 0) AS no_show_count')
            ->selectRaw('COALESCE(report_stats.revenue, 0) AS revenue')
            ->orderByDesc('revenue')
            ->orderBy('users.name')
            ->get();

        return $barbers
            ->map(function (object $barber): array {
                $completed = (int) $barber->completed_count;
                $cancelled = (int) $barber->cancelled_count;
                $noShow = (int) $barber->no_show_count;
                $resolved = $completed + $cancelled + $noShow;
                $revenue = round((float) $barber->revenue, 2);

                return [
                    'id' => (int) $barber->id,
                    'name' => $barber->name,
                    'completed' => $completed,
                    'revenue' => $revenue,
                    'average_ticket' => $completed > 0 ? round($revenue / $completed, 2) : null,
                    'cancellation_rate' => $this->rate($cancelled, $resolved),
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{days: array<int, string>, rows: array<int, array{hour: string, counts: array<int, int>}>, total: int, max_count: int}
     */
    private function demand(array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = $this->appointmentsQuery($filters)
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end))
            ->select('citas.fecha_cita', 'citas.hora_inicio')
            ->selectRaw('COUNT(DISTINCT citas.id) AS appointment_count')
            ->groupBy('citas.fecha_cita', 'citas.hora_inicio')
            ->get();

        $countsByHour = [];
        $days = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
        $total = 0;

        foreach ($rows as $row) {
            $dayIndex = CarbonImmutable::parse((string) $row->fecha_cita)->dayOfWeekIso - 1;
            $hour = substr((string) $row->hora_inicio, 0, 2).':00';
            $count = (int) $row->appointment_count;
            $countsByHour[$hour] ??= array_fill(0, 7, 0);
            $countsByHour[$hour][$dayIndex] += $count;
            $total += $count;
        }

        ksort($countsByHour);
        $heatmapRows = [];
        $maxCount = 0;

        foreach ($countsByHour as $hour => $counts) {
            $maxCount = max($maxCount, ...$counts);
            $heatmapRows[] = ['hour' => $hour, 'counts' => $counts];
        }

        return [
            'days' => $days,
            'rows' => $heatmapRows,
            'total' => $total,
            'max_count' => $maxCount,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{new: int, returning: int, total: int, rate: ?float}
     */
    private function customerStats(
        array $filters,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): array {
        $historical = $this->appointmentsQuery($filters)
            ->where('citas.estado', 'completada')
            ->where('citas.fecha_cita', '<=', $end->endOfDay())
            ->select('citas.cliente_id')
            ->selectRaw('COUNT(DISTINCT citas.id) AS historical_visits')
            ->groupBy('citas.cliente_id');

        $current = $this->appointmentsQuery($filters)
            ->join('clientes', 'clientes.id', '=', 'citas.cliente_id')
            ->whereNull('clientes.deleted_at')
            ->where('citas.estado', 'completada')
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));
        $amount = $this->joinSelectedService($current, $filters)
            ? 'report_detail.precio_cobrado'
            : 'citas.precio_total';

        $clients = $current
            ->leftJoinSub($historical, 'report_history', function (JoinClause $join): void {
                $join->on('report_history.cliente_id', '=', 'clientes.id');
            })
            ->select('clientes.id', 'report_history.historical_visits')
            ->selectRaw('COUNT(DISTINCT citas.id) AS period_visits')
            ->selectRaw("COALESCE(SUM({$amount}), 0) AS period_revenue")
            ->groupBy('clientes.id', 'report_history.historical_visits')
            ->get();

        $returning = $clients->filter(
            fn (object $client): bool => (int) $client->historical_visits > 1,
        )->count();
        $total = $clients->count();

        return [
            'new' => $total - $returning,
            'returning' => $returning,
            'total' => $total,
            'rate' => $this->rate($returning, $total),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{id: int, name: string, phone: string, visits: int, total_spent: float, last_visit: string}>
     */
    private function topClients(
        array $filters,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): array {
        $query = $this->appointmentsQuery($filters)
            ->join('clientes', 'clientes.id', '=', 'citas.cliente_id')
            ->whereNull('clientes.deleted_at')
            ->where('citas.estado', 'completada')
            ->whereBetween('citas.fecha_cita', $this->dateBounds($start, $end));
        $amount = $this->joinSelectedService($query, $filters)
            ? 'report_detail.precio_cobrado'
            : 'citas.precio_total';

        return $query
            ->select('clientes.id', 'clientes.nombre', 'clientes.telefono')
            ->selectRaw('COUNT(DISTINCT citas.id) AS visits')
            ->selectRaw("COALESCE(SUM({$amount}), 0) AS total_spent")
            ->selectRaw('MAX(citas.fecha_cita) AS last_visit')
            ->groupBy('clientes.id', 'clientes.nombre', 'clientes.telefono')
            ->orderByDesc('visits')
            ->orderByDesc('total_spent')
            ->orderBy('clientes.nombre')
            ->limit(10)
            ->get()
            ->map(fn (object $client): array => [
                'id' => (int) $client->id,
                'name' => $client->nombre,
                'phone' => $client->telefono,
                'visits' => (int) $client->visits,
                'total_spent' => round((float) $client->total_spent, 2),
                'last_visit' => (string) $client->last_visit,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function appointmentsQuery(array $filters): Builder
    {
        $query = DB::table('citas')->whereNull('citas.deleted_at');

        if ($filters['barbero_id'] !== null) {
            $query->where('citas.barbero_id', $filters['barbero_id']);
        }

        if ($filters['servicio_id'] !== null) {
            $query->whereExists(function (Builder $details) use ($filters): void {
                $details->selectRaw('1')
                    ->from('detalle_cita as report_filter_details')
                    ->whereColumn('report_filter_details.cita_id', 'citas.id')
                    ->where('report_filter_details.servicio_id', $filters['servicio_id']);
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function joinSelectedService(Builder $query, array $filters): bool
    {
        if ($filters['servicio_id'] === null) {
            return false;
        }

        $query->join('detalle_cita as report_detail', function (JoinClause $join) use ($filters): void {
            $join->on('report_detail.cita_id', '=', 'citas.id')
                ->where('report_detail.servicio_id', $filters['servicio_id']);
        });

        return true;
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function dateBounds(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return [$start->startOfDay(), $end->endOfDay()];
    }

    private function rate(int $numerator, int $denominator): ?float
    {
        return $denominator > 0 ? round($numerator / $denominator * 100, 1) : null;
    }

    private function changePercent(?float $current, ?float $previous): ?float
    {
        if ($current === null || $previous === null || $previous === 0.0) {
            return null;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    private function periodLabel(string $period): string
    {
        return [
            'today' => 'Hoy',
            'this_week' => 'Esta semana',
            'this_month' => 'Este mes',
            'last_month' => 'Mes pasado',
            'last_3_months' => 'Últimos 3 meses',
            'custom' => 'Rango personalizado',
        ][$period] ?? 'Este mes';
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function previousRange(
        array $filters,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): array {
        if (in_array($filters['period'], ['this_month', 'last_month'], true)) {
            $previousStart = $start->subMonth()->startOfMonth();

            return [$previousStart, $previousStart->endOfMonth()];
        }

        $days = (int) $start->diffInDays($end) + 1;
        $previousEnd = $start->subDay();

        return [$previousEnd->subDays($days - 1), $previousEnd];
    }
}
