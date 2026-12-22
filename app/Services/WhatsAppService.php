<?php

namespace App\Services;

use App\Models\Cita;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private ?string $failureReason = null;

    public function sendAppointmentReminder(Cita $reserva): bool
    {
        $this->failureReason = null;
        $phone = $reserva->cliente?->telefono;
        $recipient = is_string($phone) ? PhoneNumberNormalizer::normalize($phone) : null;

        if ($recipient === null) {
            $this->failureReason = 'El teléfono del cliente no tiene un formato válido.';

            Log::error('WhatsApp appointment reminder has no valid recipient.', [
                'cita_id' => $reserva->getKey(),
            ]);

            return false;
        }

        $token = config('services.whatsapp.token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (! is_string($token) || $token === '' || ! is_string($phoneNumberId) || $phoneNumberId === '') {
            $this->failureReason = 'Las credenciales de WhatsApp Cloud API no están configuradas.';

            Log::error('WhatsApp Cloud API credentials are not configured.', [
                'cita_id' => $reserva->getKey(),
            ]);

            return false;
        }

        $apiVersion = config('services.whatsapp.api_version', 'v21.0');
        $endpoint = "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => config('services.whatsapp.template_name', 'recordatorio_cita_24h'),
                'language' => [
                    'code' => config('services.whatsapp.template_lang', 'es'),
                ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $reserva->cliente->nombre],
                            ['type' => 'text', 'text' => Carbon::parse($reserva->fecha_cita)->format('d/m/Y')],
                            ['type' => 'text', 'text' => substr($reserva->hora_inicio, 0, 5)],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            Log::error('WhatsApp Cloud API connection failed.', [
                'cita_id' => $reserva->getKey(),
                'exception' => $exception->getMessage(),
            ]);

            $this->failureReason = 'No fue posible conectar con WhatsApp Cloud API o se agotó el tiempo de espera.';

            return false;
        }

        if (! $response->successful()) {
            $metaError = $response->json('error');
            $metaMessage = is_array($metaError) ? ($metaError['message'] ?? null) : null;
            $this->failureReason = is_string($metaMessage)
                ? mb_substr($metaMessage, 0, 1000)
                : "WhatsApp Cloud API respondió con HTTP {$response->status()}.";

            Log::error('WhatsApp Cloud API rejected the appointment reminder.', [
                'cita_id' => $reserva->getKey(),
                'status' => $response->status(),
                'meta_error' => $metaError,
            ]);

            return false;
        }

        Log::info('WhatsApp appointment reminder sent.', [
            'cita_id' => $reserva->getKey(),
            'meta_message_id' => $response->json('messages.0.id'),
        ]);

        return true;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }
}
