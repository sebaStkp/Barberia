<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\HorarioAtencion;
use Carbon\Carbon;

class DisponibilidadService
{
    // INTERVALOS VARIABLES TOMA EN CUENTA LA DURACION DE CADA SERVICIO
    // public function obtenerHorasDisponibles(
    //     int $barberoId,
    //     string $fecha,
    //     int $duracionTotalMinutos = 60
    // ): array {
    //     $fechaCarbon = Carbon::parse($fecha);
    //     $diaSemana = $fechaCarbon->dayOfWeek;

    //     $horario = HorarioAtencion::where('barbero_id', $barberoId)
    //         ->where('dia_semana', $diaSemana)
    //         ->first();

    //     if (! $horario) {
    //         return [];
    //     }

    //     $citasOcupadas = Cita::where('barbero_id', $barberoId)
    //         ->whereDate('fecha_cita', $fecha)
    //         ->where('estado', 'confirmada')
    //         ->get(['hora_inicio', 'hora_fin']);

    //     $cursorInicio = Carbon::parse("{$fecha} {$horario->hora_apertura}");
    //     $horaCierre = Carbon::parse("{$fecha} {$horario->hora_cierre}");

    //     $horasDisponibles = [];

    //     while ($cursorInicio->copy()->addMinutes($duracionTotalMinutos)->lte($horaCierre)) {
    //         $cursorFin = $cursorInicio->copy()->addMinutes($duracionTotalMinutos);

    //         $chocaAlmuerzo = false;
    //         if ($horario->inicio_almuerzo && $horario->fin_almuerzo) {
    //             $almuerzoInicio = Carbon::parse("{$fecha} {$horario->inicio_almuerzo}");
    //             $almuerzoFin = Carbon::parse("{$fecha} {$horario->fin_almuerzo}");

    //             if ($cursorInicio->lt($almuerzoFin) && $cursorFin->gt($almuerzoInicio)) {
    //                 $chocaAlmuerzo = true;
    //             }
    //         }

    //         $chocaConCita = $citasOcupadas->some(function ($cita) use ($fecha, $cursorInicio, $cursorFin) {
    //             $citaInicio = Carbon::parse("{$fecha} {$cita->hora_inicio}");
    //             $citaFin = Carbon::parse("{$fecha} {$cita->hora_fin}");

    //             return $cursorInicio->lt($citaFin) && $cursorFin->gt($citaInicio);
    //         });

    //         $esPasada = $fechaCarbon->isToday() && $cursorInicio->lt(now());

    //         if (! $chocaAlmuerzo && ! $chocaConCita && ! $esPasada) {
    //             $horasDisponibles[] = $cursorInicio->format('H:i');
    //         }

    //         $cursorInicio->addMinutes($duracionTotalMinutos);
    //     }

    //     return $horasDisponibles;
    //     /**[
    //         "09:00",
    //         "11:00",
    //         "12:00",
    //         "14:00",
    //         "16:00"
    //     ] */
    // }

    /**
     * @return array<int, array{hora: string, disponible: bool}>
     */
    public function obtenerHorarios(
        int $barberoId,
        string $fecha,
        int $duracionTotalMinutos,
        ?int $intervaloMinutos = null
    ): array {
        $fechaCarbon = Carbon::parse($fecha, (string) config('app.timezone'));
        $diaSemana = $fechaCarbon->dayOfWeek;

        $horario = HorarioAtencion::where('barbero_id', $barberoId)
            ->where('dia_semana', $diaSemana)
            ->first();

        if (! $horario) {
            return [];
        }

        $intervaloMinutos ??= $horario->intervalo_minutos ?? 60;

        $citasOcupadas = Cita::where('barbero_id', $barberoId)
            ->whereDate('fecha_cita', $fecha)
            ->where('estado', 'confirmada')
            ->get(['hora_inicio', 'hora_fin']);

        $cursorInicio = Carbon::parse("{$fecha} {$horario->hora_apertura}", (string) config('app.timezone'));
        $horaCierre = Carbon::parse("{$fecha} {$horario->hora_cierre}", (string) config('app.timezone'));

        $horarios = [];

        while ($cursorInicio->copy()->addMinutes($duracionTotalMinutos)->lte($horaCierre)) {
            $cursorFin = $cursorInicio->copy()->addMinutes($duracionTotalMinutos);

            $chocaAlmuerzo = false;
            if ($horario->inicio_almuerzo && $horario->fin_almuerzo) {
                $almuerzoInicio = Carbon::parse("{$fecha} {$horario->inicio_almuerzo}", (string) config('app.timezone'));
                $almuerzoFin = Carbon::parse("{$fecha} {$horario->fin_almuerzo}", (string) config('app.timezone'));

                if ($cursorInicio->lt($almuerzoFin) && $cursorFin->gt($almuerzoInicio)) {
                    $chocaAlmuerzo = true;
                }
            }

            $chocaConCita = $citasOcupadas->some(function ($cita) use ($fecha, $cursorInicio, $cursorFin) {
                $citaInicio = Carbon::parse("{$fecha} {$cita->hora_inicio}");
                $citaFin = Carbon::parse("{$fecha} {$cita->hora_fin}");

                return $cursorInicio->lt($citaFin) && $cursorFin->gt($citaInicio);
            });

            $esPasada = $fechaCarbon->isToday() && $cursorInicio->lt(now());

            if (! $chocaAlmuerzo && ! $esPasada) {
                $horarios[] = [
                    'hora' => $cursorInicio->format('H:i'),
                    'disponible' => ! $chocaConCita,
                ];
            }

            $cursorInicio->addMinutes($intervaloMinutos);
        }

        return $horarios;
    }
}
