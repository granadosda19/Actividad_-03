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
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150', 'unique:estudiantes,correo'],
            'identificacion' => ['required', 'string', 'max:50', 'unique:estudiantes,identificacion'],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],
        ];
    }
}
