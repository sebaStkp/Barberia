<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendarCitaRequest;
use App\Http\Requests\ConsultarDisponibilidadRequest;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\DetalleCita;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DisponibilidadService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReservaController extends Controller
{
    public function __construct(
        protected DisponibilidadService $disponibilidadService
    ) {}

    public function consultarDisponibilidad(ConsultarDisponibilidadRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $servicios = $this->serviciosAsignadosActivos(
            $validated['barbero_id'],
            $validated['servicios_ids'],
        );
        $duracionTotal = $servicios->sum('duracion_minutos');

        if ($duracionTotal === 0) {
            return response()->json([
                'horarios' => [],
                'horas_disponibles' => [],
            ]);
        }

        $horarios = $this->disponibilidadService->obtenerHorarios(
            $validated['barbero_id'],
            $validated['fecha'],
            $duracionTotal
        );

        return response()->json([
            'fecha' => $validated['fecha'],
            'duracion_total_minutos' => $duracionTotal,
            'horarios' => $horarios,
            'horas_disponibles' => array_values(array_map(
                fn (array $horario): string => $horario['hora'],
                array_filter($horarios, fn (array $horario): bool => $horario['disponible']),
            )),
        ]);
    }

    public function agendar(AgendarCitaRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $servicios = $this->serviciosAsignadosActivos(
            $validated['barbero_id'],
            $validated['servicios_ids'],
        );

        $duracionTotal = $servicios->sum('duracion_minutos');
        $precioTotal = $servicios->sum('precio');

        $horaInicio = Carbon::parse(
            "{$validated['fecha_cita']} {$validated['hora_inicio']}",
            (string) config('app.timezone'),
        );
        $horaFin = $horaInicio->copy()->addMinutes($duracionTotal);

        // Prevención de carreras (doble reserva simultánea)
        $ocupado = Cita::where('barbero_id', $validated['barbero_id'])
            ->whereDate('fecha_cita', $validated['fecha_cita'])
            ->where('estado', 'confirmada')
            ->where(function ($query) use ($horaInicio, $horaFin) {
                $query->where('hora_inicio', '<', $horaFin->format('H:i:s'))
                    ->where('hora_fin', '>', $horaInicio->format('H:i:s'));
            })
            ->exists();

        if ($ocupado) {
            return response()->json([
                'mensaje' => 'El horario seleccionado ya fue tomado por otro cliente. Por favor elige otro.',
            ], 422);
        }

        $cita = DB::transaction(function () use ($validated, $servicios, $horaInicio, $horaFin, $precioTotal) {
            $cliente = Cliente::firstOrCreate(
                ['telefono' => $validated['telefono_cliente']],
                ['nombre' => $validated['nombre_cliente']]
            );

            $nuevaCita = Cita::create([
                'barbero_id' => $validated['barbero_id'],
                'cliente_id' => $cliente->id,
                'fecha_cita' => $validated['fecha_cita'],
                'hora_inicio' => $horaInicio->format('H:i:s'),
                'hora_fin' => $horaFin->format('H:i:s'),
                'precio_total' => $precioTotal,
                'estado' => 'confirmada',
                'whatsapp_opt_in' => $validated['whatsapp_opt_in'] ?? false,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            foreach ($servicios as $servicio) {
                DetalleCita::create([
                    'cita_id' => $nuevaCita->id,
                    'servicio_id' => $servicio->id,
                    'precio_cobrado' => $servicio->precio,
                    'duracion_minutos' => $servicio->duracion_minutos,
                ]);
            }

            return $nuevaCita;
        });

        return response()->json([
            'mensaje' => 'Cita reservada con éxito.',
            'cita_id' => $cita->id,
        ], 201);
    }

    public function create(): InertiaResponse
    {
        $barberos = User::query()
            ->whereIn('role', ['admin', 'barbero'])
            ->where('activo', true)
            ->whereHas('servicios', fn ($query) => $query->where('servicios.activo', true))
            ->with([
                'servicios' => fn ($query) => $query
                    ->where('servicios.activo', true)
                    ->select('servicios.id', 'nombre', 'descripcion', 'duracion_minutos', 'precio', 'photo_path'),
            ])
            ->select('id', 'name', 'photo_path')
            ->get();

        return Inertia::render('Reservas/Create', [
            'barberos' => $barberos,
        ]);
    }

    /**
     * @param  array<int, int|string>  $serviciosIds
     * @return Collection<int, Servicio>
     */
    private function serviciosAsignadosActivos(int $barberoId, array $serviciosIds): Collection
    {
        $barbero = User::query()
            ->whereIn('role', ['admin', 'barbero'])
            ->where('activo', true)
            ->find($barberoId);

        if ($barbero === null) {
            throw ValidationException::withMessages([
                'barbero_id' => 'El barbero seleccionado no está disponible.',
            ]);
        }

        $servicios = $barbero->servicios()
            ->where('servicios.activo', true)
            ->whereIn('servicios.id', $serviciosIds)
            ->get();

        if ($servicios->count() !== count($serviciosIds)) {
            throw ValidationException::withMessages([
                'servicios_ids' => 'El barbero seleccionado no tiene asignado uno o más servicios activos.',
            ]);
        }

        return $servicios;
    }
}
