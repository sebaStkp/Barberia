<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DashboardDemoSeeder extends Seeder
{
    private const CLIENTS_PER_BARBER = 15;

    private const RECENT_TIME_SLOTS = ['18:00:00', '09:00:00', '10:00:00', '11:00:00', '14:00:00'];

    private const RECENT_STATUSES = ['confirmada', 'completada', 'confirmada', 'cancelada', 'no_asistio'];

    private const HISTORICAL_STATUSES = ['completada', 'cancelada', 'no_asistio'];

    public function run(): void
    {
        $barbers = User::query()
            ->whereIn('role', ['admin', 'barbero'])
            ->where('activo', true)
            ->orderBy('id')
            ->get();

        if ($barbers->isEmpty()) {
            throw new RuntimeException('No hay barberos o administradores activos para cargar datos de prueba.');
        }

        $activeServices = Servicio::query()
            ->where('activo', true)
            ->get();

        if ($activeServices->isEmpty()) {
            throw new RuntimeException('No hay servicios activos para crear citas de prueba.');
        }

        $servicesByBarber = $barbers->mapWithKeys(function (User $barber): array {
            $services = $barber->servicios()
                ->wherePivotNull('deleted_at')
                ->where('servicios.activo', true)
                ->get();

            return [$barber->id => $services];
        });

        DB::transaction(function () use ($barbers, $servicesByBarber, $activeServices): void {
            $today = Carbon::today('America/La_Paz');

            foreach ($barbers as $barber) {
                $services = $servicesByBarber->get($barber->id);

                if ($services->isEmpty()) {
                    $services = $activeServices;
                }

                for ($clientNumber = 1; $clientNumber <= self::CLIENTS_PER_BARBER; $clientNumber++) {
                    $client = $this->createClient($barber, $clientNumber);
                    $recentSlot = ($clientNumber - 1) % count(self::RECENT_TIME_SLOTS);
                    $recentDay = intdiv($clientNumber - 1, count(self::RECENT_TIME_SLOTS));
                    $monthsBack = 2 + (($clientNumber - 1) % 4);

                    $appointments = [
                        [
                            'date' => $today->copy()->subDays($recentDay),
                            'time' => self::RECENT_TIME_SLOTS[$recentSlot],
                            'status' => self::RECENT_STATUSES[$recentSlot],
                        ],
                        [
                            'date' => $today->copy()->subMonthNoOverflow()->startOfMonth()->addDays($clientNumber - 1),
                            'time' => '10:00:00',
                            'status' => 'completada',
                        ],
                        [
                            'date' => $today->copy()->startOfMonth()->subMonthsNoOverflow($monthsBack)->addDays($clientNumber - 1),
                            'time' => '11:00:00',
                            'status' => self::HISTORICAL_STATUSES[($clientNumber - 1) % count(self::HISTORICAL_STATUSES)],
                        ],
                    ];

                    foreach ($appointments as $appointmentIndex => $appointmentData) {
                        $service = $services->get(($clientNumber + $appointmentIndex - 1) % $services->count());

                        if (! $service instanceof Servicio) {
                            throw new RuntimeException("No se pudo obtener un servicio para {$barber->name}.");
                        }

                        $this->createAppointment(
                            $barber,
                            $client,
                            $service,
                            $appointmentData['date'],
                            $appointmentData['time'],
                            $appointmentData['status'],
                        );
                    }
                }
            }
        });
    }

    private function createClient(User $barber, int $clientNumber): Cliente
    {
        return Cliente::query()->updateOrCreate(
            [
                'telefono' => sprintf('00000000%04d%02d', $barber->id, $clientNumber),
            ],
            [
                'nombre' => sprintf('Prueba %s %02d', $barber->name, $clientNumber),
                'observaciones' => 'Cliente ficticio para probar el dashboard.',
            ],
        );
    }

    private function createAppointment(
        User $barber,
        Cliente $client,
        Servicio $service,
        Carbon $date,
        string $startTime,
        string $status,
    ): Cita {
        $startAt = Carbon::parse($date->toDateString().' '.$startTime, 'America/La_Paz');
        $endAt = $startAt->copy()->addMinutes($service->duracion_minutos);

        $appointment = Cita::query()
            ->where('barbero_id', $barber->id)
            ->where('cliente_id', $client->id)
            ->whereDate('fecha_cita', $date->toDateString())
            ->whereTime('hora_inicio', $startTime)
            ->first() ?? new Cita([
                'barbero_id' => $barber->id,
                'cliente_id' => $client->id,
                'fecha_cita' => $date->toDateString(),
                'hora_inicio' => $startTime,
            ]);

        $appointment->fill([
            'hora_fin' => $endAt->format('H:i:s'),
            'precio_total' => $service->precio,
            'estado' => $status,
            'observaciones' => 'Datos ficticios para pruebas del dashboard.',
            'whatsapp_opt_in' => false,
        ])->save();

        $appointment->detalles()->delete();
        $appointment->detalles()->create([
            'servicio_id' => $service->id,
            'precio_cobrado' => $service->precio,
            'duracion_minutos' => $service->duracion_minutos,
        ]);

        return $appointment;
    }
}
