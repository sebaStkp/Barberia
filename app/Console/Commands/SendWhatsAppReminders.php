<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsAppReminderJob;
use App\Models\Cita;
use App\Services\PhoneNumberNormalizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

#[Signature('reservas:enviar-recordatorios')]
#[Description('Encola los recordatorios de WhatsApp para las citas de las próximas 24 horas')]
class SendWhatsAppReminders extends Command
{
    public function handle(): int
    {
        $now = now();
        $windowStart = $now->copy()->addHours(23);
        $windowEnd = $now->copy()->addDay();
        $businessTimezone = (string) config('app.timezone');
        $queuedCount = 0;

        Cita::query()
            ->with('cliente')
            ->where('estado', 'confirmada')
            ->where('whatsapp_opt_in', true)
            ->whereNull('recordatorio_enviado_at')
            ->whereDate('fecha_cita', '>=', $windowStart->toDateString())
            ->whereDate('fecha_cita', '<=', $windowEnd->toDateString())
            ->whereHas('cliente')
            ->chunkById(
                100,
                /**
                 * @param  Collection<int, Cita>  $citas
                 */
                function (Collection $citas) use ($windowStart, $windowEnd, $businessTimezone, &$queuedCount): void {
                    foreach ($citas as $cita) {
                        if (
                            $cita->cliente === null
                            || PhoneNumberNormalizer::normalize($cita->cliente->telefono) === null
                        ) {
                            continue;
                        }

                        $appointmentAt = Carbon::parse(
                            $cita->fecha_cita,
                            $businessTimezone,
                        )->setTimeFromTimeString($cita->hora_inicio);

                        if (
                            $appointmentAt->lt($windowStart)
                            || $appointmentAt->gt($windowEnd)
                        ) {
                            continue;
                        }

                        SendWhatsAppReminderJob::dispatch($cita);
                        $queuedCount++;
                    }
                },
            );

        $this->info("Se encolaron {$queuedCount} recordatorios.");

        return self::SUCCESS;
    }
}
