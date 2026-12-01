<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEstudianteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:255', 'unique:estudiantes,correo'],
            'identificacion' => ['required', 'string', 'max:50', 'unique:estudiantes,identificacion'],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],
        ];
    }
}

