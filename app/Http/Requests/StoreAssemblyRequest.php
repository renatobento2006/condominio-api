<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssemblyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'date' => 'required|date|after_or_equal:today',
        ];
    }

    // Nomes dos campos nas mensagens de erro, iguais aos rótulos do formulário no React
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'description' => 'ordem de trabalhos',
            'date' => 'data',
        ];
    }

    // A mensagem por omissão diria "posterior a today"
    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'A data da assembleia não pode ser no passado.',
        ];
    }
}
