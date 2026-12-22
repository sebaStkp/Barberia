<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Protegido previamente por middleware auth
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'duracion_minutos' => ['required', 'integer', 'min:5', 'max:480'],
            'precio' => ['required', 'numeric', 'min:0'],
            'activo' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del servicio es obligatorio.',
            'duracion_minutos.required' => 'Debes ingresar la duración estimada.',
            'duracion_minutos.min' => 'La duración mínima es de 5 minutos.',
            'precio.required' => 'El precio del servicio es obligatorio.',
            'precio.min' => 'El precio no puede ser negativo.',
        ];
    }
}