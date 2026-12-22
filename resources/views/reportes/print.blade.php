<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Reporte de {{ $empresa['nombre_empresa'] }}</title>
        <style>
            :root { color-scheme: light; font-family: Arial, sans-serif; color: #172033; }
            body { margin: 0; background: #f3f5f8; }
            main { max-width: 1100px; margin: 32px auto; padding: 32px; background: #fff; }
            header { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; border-bottom: 2px solid {{ $empresa['color_primario'] }}; padding-bottom: 20px; }
            h1, h2, p { margin: 0; }
            h1 { font-size: 26px; }
            h2 { margin: 28px 0 12px; font-size: 17px; }
            p, small { color: #596579; }
            .actions { margin: 20px 0; text-align: right; }
            button { border: 0; border-radius: 6px; background: {{ $empresa['color_primario'] }}; color: #111827; padding: 10px 16px; font-weight: 700; cursor: pointer; }
            .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 20px; }
            .kpi { border: 1px solid #d9dee7; border-radius: 8px; padding: 14px; }
            .kpi strong { display: block; margin-top: 8px; font-size: 20px; }
            table { width: 100%; border-collapse: collapse; font-size: 12px; }
            th, td { padding: 9px 8px; border-bottom: 1px solid #d9dee7; text-align: left; }
            th { background: #f3f5f8; }
            .note { margin-top: 20px; font-size: 12px; }
            @media (max-width: 700px) {
                main { margin: 0; padding: 18px; }
                .kpis { grid-template-columns: repeat(2, 1fr); }
                header { flex-direction: column; }
            }
            @media print {
                body { background: #fff; }
                main { max-width: none; margin: 0; padding: 0; }
                .actions { display: none; }
                h2, table, .kpis { break-inside: avoid; }
                @page { margin: 16mm; }
            }
        </style>
    </head>
    <body>
        <main>
            <header>
                <div>
                    @if ($empresa['logo_url'])
                        <img src="{{ $empresa['logo_url'] }}" alt="Logo de {{ $empresa['nombre_empresa'] }}" style="max-width: 100px; max-height: 60px; object-fit: contain;">
                    @endif
                    <p>{{ $empresa['nombre_empresa'] }} · Reportes y Analítica</p>
                    <h1>Resumen de desempeño</h1>
                    @if ($empresa['direccion'])
                        <p>{{ $empresa['direccion'] }}</p>
                    @endif
                    @if ($empresa['telefono'] || $empresa['nit'])
                        <p>
                            {{ $empresa['telefono'] }}
                            @if ($empresa['telefono'] && $empresa['nit']) · @endif
                            @if ($empresa['nit']) NIT: {{ $empresa['nit'] }} @endif
                        </p>
                    @endif
                    <p>
                        {{ $report['period_label'] }}:
                        {{ \Illuminate\Support\Carbon::parse($report['filters']['start_date'])->format('d/m/Y') }}
                        al
                        {{ \Illuminate\Support\Carbon::parse($report['filters']['end_date'])->format('d/m/Y') }}
                    </p>
                </div>
                <small>Generado {{ now()->format('d/m/Y H:i') }}</small>
            </header>

            <div class="actions">
                <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
            </div>

            <section class="kpis">
                <div class="kpi">
                    <small>Ingresos atendidos</small>
                    <strong>Bs {{ number_format($report['summary']['revenue']['actual'], 2, ',', '.') }}</strong>
                </div>
                <div class="kpi">
                    <small>Proyección confirmada</small>
                    <strong>Bs {{ number_format($report['summary']['revenue']['projected'], 2, ',', '.') }}</strong>
                </div>
                <div class="kpi">
                    <small>Ticket promedio</small>
                    <strong>
                        {{ $report['summary']['average_ticket']['value'] === null ? '—' : 'Bs ' . number_format($report['summary']['average_ticket']['value'], 2, ',', '.') }}
                    </strong>
                </div>
                <div class="kpi">
                    <small>Asistencia</small>
                    <strong>
                        {{ $report['summary']['attendance']['rate'] === null ? '—' : $report['summary']['attendance']['rate'] . '%' }}
                    </strong>
                </div>
            </section>

            <h2>Asistencia y retención</h2>
            <table>
                <thead>
                    <tr><th>Indicador</th><th>Resultado</th><th>Contexto</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Cancelación</td>
                        <td>{{ $report['summary']['attendance']['cancellation_rate'] === null ? '—' : $report['summary']['attendance']['cancellation_rate'] . '%' }}</td>
                        <td>{{ $report['summary']['attendance']['cancelled_count'] }} citas</td>
                    </tr>
                    <tr>
                        <td>No asistió</td>
                        <td>{{ $report['summary']['attendance']['no_show_rate'] === null ? '—' : $report['summary']['attendance']['no_show_rate'] . '%' }}</td>
                        <td>{{ $report['summary']['attendance']['no_show_count'] }} citas</td>
                    </tr>
                    <tr>
                        <td>Clientes recurrentes</td>
                        <td>{{ $report['summary']['retention']['rate'] === null ? '—' : $report['summary']['retention']['rate'] . '%' }}</td>
                        <td>{{ $report['summary']['retention']['returning_clients'] }} recurrentes · {{ $report['summary']['retention']['new_clients'] }} nuevos</td>
                    </tr>
                </tbody>
            </table>

            <h2>Servicios con más visitas atendidas</h2>
            <table>
                <thead>
                    <tr><th>Servicio</th><th>Visitas</th><th>Ingresos</th><th>% de ingresos</th></tr>
                </thead>
                <tbody>
                    @forelse ($report['services'] as $service)
                        <tr>
                            <td>{{ $service['name'] }}</td>
                            <td>{{ $service['visits'] }}</td>
                            <td>Bs {{ number_format($service['revenue'], 2, ',', '.') }}</td>
                            <td>{{ $service['revenue_percent'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No hay servicios atendidos en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h2>Rendimiento por barbero</h2>
            <table>
                <thead>
                    <tr><th>Barbero</th><th>Atendidas</th><th>Ingresos</th><th>Ticket promedio</th><th>Cancelación</th></tr>
                </thead>
                <tbody>
                    @forelse ($report['barbers'] as $barber)
                        <tr>
                            <td>{{ $barber['name'] }}</td>
                            <td>{{ $barber['completed'] }}</td>
                            <td>Bs {{ number_format($barber['revenue'], 2, ',', '.') }}</td>
                            <td>{{ $barber['average_ticket'] === null ? '—' : 'Bs ' . number_format($barber['average_ticket'], 2, ',', '.') }}</td>
                            <td>{{ $barber['cancellation_rate'] === null ? '—' : $barber['cancellation_rate'] . '%' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No hay datos de barberos en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h2>Clientes frecuentes</h2>
            <table>
                <thead>
                    <tr><th>Cliente</th><th>Teléfono</th><th>Visitas</th><th>Gasto del periodo</th><th>Última visita</th></tr>
                </thead>
                <tbody>
                    @forelse ($report['top_clients'] as $client)
                        <tr>
                            <td>{{ $client['name'] }}</td>
                            <td>{{ $client['phone'] }}</td>
                            <td>{{ $client['visits'] }}</td>
                            <td>Bs {{ number_format($client['total_spent'], 2, ',', '.') }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($client['last_visit'])->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No hay visitas atendidas en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <p class="note">
                Los ingresos atendidos se estiman con el precio de las citas completadas. El sistema no registra pagos individuales.
            </p>
        </main>
    </body>
</html>
