<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarDisponibilidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Endpoint público
    }

    public function rules(): array
    {
        return [
            'barbero_id' => ['required', 'exists:users,id'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'servicios_ids' => ['required', 'array', 'min:1'],
            'servicios_ids.*' => ['integer', 'distinct', 'exists:servicios,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'barbero_id.required' => 'Debes seleccionar un barbero.',
            'barbero_id.exists' => 'El barbero seleccionado no existe.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.after_or_equal' => 'No puedes consultar disponibilidad en fechas pasadas.',
            'servicios_ids.required' => 'Debes seleccionar al menos un servicio.',
            'servicios_ids.min' => 'Debes seleccionar al menos un servicio.',
            'servicios_ids.*.exists' => 'Uno de los servicios seleccionados no es válido.',
            'servicios_ids.*.distinct' => 'No puedes seleccionar un servicio más de una vez.',
        ];
    }
}