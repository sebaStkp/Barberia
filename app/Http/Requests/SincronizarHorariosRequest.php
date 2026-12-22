<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarHorariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Protegido previamente por middleware auth
    }

    public function rules(): array
    {
        return [
            'horarios' => ['required', 'array', 'min:1'],
            'horarios.*.dia_semana' => ['required', 'integer', 'between:0,6'],
            'horarios.*.hora_apertura' => ['required', 'date_format:H:i'],
            'horarios.*.hora_cierre' => ['required', 'date_format:H:i', 'after:horarios.*.hora_apertura'],
            'horarios.*.inicio_almuerzo' => ['nullable', 'date_format:H:i'],
            'horarios.*.fin_almuerzo' => [
                'nullable',
                'date_format:H:i',
                'required_with:horarios.*.inicio_almuerzo',
                'after:horarios.*.inicio_almuerzo',
            ],
            'horarios.*.intervalo_minutos' => ['required', 'integer', 'in:15,30,45,60'],
        ];
    }

    public function messages(): array
    {
        return [
            'horarios.required' => 'Debes definir al menos un día laboral.',
            'horarios.*.dia_semana.between' => 'El día de la semana debe estar entre 0 (domingo) y 6 (sábado).',
            'horarios.*.hora_cierre.after' => 'La hora de cierre debe ser posterior a la hora de apertura.',
            'horarios.*.fin_almuerzo.after' => 'El fin del almuerzo debe ser posterior al inicio del almuerzo.',
            'horarios.*.fin_almuerzo.required_with' => 'Debes definir la hora de fin si colocas inicio de almuerzo.',
        ];
    }
}