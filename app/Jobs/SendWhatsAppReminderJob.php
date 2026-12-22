<?php

namespace App\Jobs;

use App\Models\Cita;
use App\Services\PhoneNumberNormalizer;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendWhatsAppReminderJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 86400;

    public int $citaId;

    public function __construct(Cita $cita)
    {
        $this->citaId = (int) $cita->getKey();
    }

    public function uniqueId(): string
    {
        return (string) $this->citaId;
    }

    public function handle(WhatsAppService $whatsAppService): void
    {
        $cita = Cita::query()->with('cliente')->find($this->citaId);

        if (
            $cita === null
            || $cita->estado !== 'confirmada'
            || ! $cita->whatsapp_opt_in
            || $cita->recordatorio_enviado_at !== null
        ) {
            return;
        }

        if ($cita->cliente === null || PhoneNumberNormalizer::normalize($cita->cliente->telefono) === null) {
            Log::warning('WhatsApp appointment reminder skipped because the client phone is invalid.', [
                'cita_id' => $cita->getKey(),
            ]);

            $cita->newQuery()->whereKey($cita->getKey())
                ->whereNull('recordatorio_enviado_at')
                ->update(['recordatorio_error' => 'El teléfono del cliente no tiene un formato válido.']);

            return;
        }

        if (! $whatsAppService->sendAppointmentReminder($cita)) {
            $cita->newQuery()->whereKey($cita->getKey())
                ->whereNull('recordatorio_enviado_at')
                ->update([
                    'recordatorio_error' => $whatsAppService->failureReason()
                        ?? 'No se pudo enviar el recordatorio por WhatsApp; revisa el log de integración.',
                ]);

            return;
        }

        $cita->newQuery()->whereKey($cita->getKey())
            ->whereNull('recordatorio_enviado_at')
            ->update([
                'recordatorio_enviado_at' => now(),
                'recordatorio_error' => null,
            ]);
    }
}
