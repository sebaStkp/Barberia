<?php

namespace App\Http\Controllers;

use App\Models\EmpresaConfiguracion;
use App\Services\ReporteService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function index(Request $request, ReporteService $reportes): Response
    {
        $filters = $this->validatedFilters($request);

        return Inertia::render('Reportes/Index', [
            'report' => $reportes->build($filters),
            ...$reportes->filterOptions(),
        ]);
    }

    public function csv(Request $request, ReporteService $reportes): StreamedResponse
    {
        $report = $reportes->build($this->validatedFilters($request));
        $filename = 'reporte-'.Str::slug(EmpresaConfiguracion::cached()['nombre_empresa']).'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('No se pudo iniciar la exportación CSV.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            $this->writeCsvReport($output, $report);
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request, ReporteService $reportes): View
    {
        return view('reportes.print', [
            'report' => $reportes->build($this->validatedFilters($request)),
            'empresa' => EmpresaConfiguracion::cached(),
        ]);
    }

    /**
     * @return array{period: string, start_date: ?string, end_date: ?string, barbero_id: ?int, servicio_id: ?int}
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'period' => [
                'nullable',
                Rule::in(['today', 'this_week', 'this_month', 'last_month', 'last_3_months', 'custom']),
            ],
            'start_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'end_date' => [
                'nullable',
                'required_if:period,custom',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
            'barbero_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn (Builder $query) => $query
                        ->whereIn('role', ['admin', 'barbero'])
                        ->where('activo', true),
                ),
            ],
            'servicio_id' => [
                'nullable',
                'integer',
                Rule::exists('servicios', 'id')->where(
                    fn (Builder $query) => $query
                        ->where('activo', true)
                        ->whereNull('deleted_at'),
                ),
            ],
        ]);

        return [
            'period' => $filters['period'] ?? 'this_month',
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
            'barbero_id' => isset($filters['barbero_id']) ? (int) $filters['barbero_id'] : null,
            'servicio_id' => isset($filters['servicio_id']) ? (int) $filters['servicio_id'] : null,
        ];
    }

    /**
     * @param  resource  $output
     * @param  array<string, mixed>  $report
     */
    private function writeCsvReport($output, array $report): void
    {
        $writeRow = function (array $row) use ($output): void {
            fputcsv(
                $output,
                array_map(fn (mixed $value): mixed => $this->safeCsvValue($value), $row),
                ';',
                '"',
                '',
            );
        };

        $writeRow(['Reporte de '.EmpresaConfiguracion::cached()['nombre_empresa']]);
        $company = EmpresaConfiguracion::cached();
        $writeRow(['Dirección', $company['direccion']]);
        $writeRow(['Teléfono', $company['telefono']]);
        $writeRow(['NIT', $company['nit']]);
        $writeRow(['Periodo', $report['period_label']]);
        $writeRow(['Desde', $report['filters']['start_date']]);
        $writeRow(['Hasta', $report['filters']['end_date']]);
        $writeRow(['Periodo anterior', $report['previous_range']['start_date'].' - '.$report['previous_range']['end_date']]);
        $writeRow([]);
        $writeRow(['Indicadores', 'Valor', 'Variación vs. periodo anterior (%)']);
        $writeRow([
            'Ingresos atendidos',
            $report['summary']['revenue']['actual'],
            $report['summary']['revenue']['change_percent'],
        ]);
        $writeRow([
            'Proyección confirmada',
            $report['summary']['revenue']['projected'],
            $report['summary']['revenue']['projected_change_percent'],
        ]);
        $writeRow([
            'Ticket promedio',
            $report['summary']['average_ticket']['value'],
            $report['summary']['average_ticket']['change_percent'],
        ]);
        $writeRow([
            'Tasa de asistencia (%)',
            $report['summary']['attendance']['rate'],
            $report['summary']['attendance']['change_percent'],
        ]);
        $writeRow([
            'Retención de clientes (%)',
            $report['summary']['retention']['rate'],
            $report['summary']['retention']['change_percent'],
        ]);
        $writeRow([]);
        $writeRow(['Evolución', 'Fecha de inicio', 'Citas', 'Ingresos atendidos', 'Proyección confirmada']);

        foreach ($report['trend']['points'] as $point) {
            $writeRow([
                'Evolución',
                $point['date'],
                $point['appointments'],
                $point['actual_income'],
                $point['projected_income'],
            ]);
        }

        $writeRow([]);
        $writeRow(['Servicios', 'Visitas atendidas', 'Ingresos', 'Porcentaje de ingresos (%)']);

        foreach ($report['services'] as $service) {
            $writeRow([
                $service['name'],
                $service['visits'],
                $service['revenue'],
                $service['revenue_percent'],
            ]);
        }

        $writeRow([]);
        $writeRow(['Barberos', 'Citas atendidas', 'Ingresos', 'Ticket promedio', 'Cancelación (%)']);

        foreach ($report['barbers'] as $barber) {
            $writeRow([
                $barber['name'],
                $barber['completed'],
                $barber['revenue'],
                $barber['average_ticket'],
                $barber['cancellation_rate'],
            ]);
        }

        $writeRow([]);
        $writeRow(['Clientes frecuentes', 'Teléfono', 'Visitas', 'Gasto en el periodo', 'Última visita']);

        foreach ($report['top_clients'] as $client) {
            $writeRow([
                $client['name'],
                $client['phone'],
                $client['visits'],
                $client['total_spent'],
                $client['last_visit'],
            ]);
        }
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
