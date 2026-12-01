<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', 'unique:estudiantes,codigo'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:estudiantes,email'],
            'carrera' => ['required', 'string', 'max:120'],
            'semestre' => ['required', 'integer', 'min:1', 'max:12'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El codigo del estudiante es obligatorio.',
            'codigo.unique' => 'Ya existe un estudiante registrado con ese codigo.',
            'email.unique' => 'Ya existe un estudiante registrado con ese correo electronico.',
            'semestre.min' => 'El semestre debe ser al menos 1.',
            'semestre.max' => 'El semestre no puede ser mayor a 12.',
        ];
    }
}
