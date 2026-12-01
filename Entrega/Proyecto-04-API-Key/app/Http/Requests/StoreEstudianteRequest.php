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
            'identificacion' => ['required', 'string', 'max:30', 'unique:estudiantes,identificacion'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'email', 'max:255', 'unique:estudiantes,correo'],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],
            'carrera' => ['sometimes', 'nullable', 'string', 'max:120'],
            'semestre' => ['sometimes', 'integer', 'min:1', 'max:12'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identificacion.required' => 'La identificacion del estudiante es obligatoria.',
            'identificacion.unique' => 'Ya existe un estudiante registrado con esa identificacion.',
            'correo.required' => 'El correo electronico es obligatorio.',
            'correo.unique' => 'Ya existe un estudiante registrado con ese correo electronico.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'semestre.min' => 'El semestre debe ser al menos 1.',
            'semestre.max' => 'El semestre no puede ser mayor a 12.',
        ];
    }
}
