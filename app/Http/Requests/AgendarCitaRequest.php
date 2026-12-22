<?php

namespace App\Http\Requests;

use App\Services\PhoneNumberNormalizer;
use Illuminate\Foundation\Http\FormRequest;

class AgendarCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Endpoint público
    }

    /**
     * @return array<string, array<int, \Closure|string>>
     */
    public function rules(): array
    {
        return [
            'barbero_id' => ['required', 'exists:users,id'],
            'fecha_cita' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'servicios_ids' => ['required', 'array', 'min:1'],
            'servicios_ids.*' => ['integer', 'distinct', 'exists:servicios,id'],
            'nombre_cliente' => ['required', 'string', 'max:200'],
            'telefono_cliente' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || PhoneNumberNormalizer::normalize($value) === null) {
                        $fail('Ingresa un número válido con código de país o un celular boliviano de 8 dígitos.');
                    }
                },
            ],
            'whatsapp_opt_in' => ['sometimes', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('telefono_cliente');

        if (is_string($phone)) {
            $normalizedPhone = PhoneNumberNormalizer::normalize($phone);

            if ($normalizedPhone !== null) {
                $this->merge(['telefono_cliente' => $normalizedPhone]);
            }
        }
    }

    public function messages(): array
    {
        return [
            'barbero_id.required' => 'Debes asignar un barbero para la cita.',
            'fecha_cita.after_or_equal' => 'La fecha de la cita no puede ser en el pasado.',
            'hora_inicio.required' => 'Debes seleccionar una hora de inicio.',
            'hora_inicio.date_format' => 'El formato de hora debe ser HH:mm.',
            'servicios_ids.required' => 'Debes elegir al menos un servicio.',
            'servicios_ids.*.distinct' => 'No puedes seleccionar un servicio más de una vez.',
            'nombre_cliente.required' => 'El nombre del cliente es obligatorio.',
            'telefono_cliente.required' => 'El número de teléfono es obligatorio para contactarte.',
        ];
    }
}
