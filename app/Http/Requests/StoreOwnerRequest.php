<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            // Só frações sem dono: sem isto, registar alguém numa fração ocupada substituía o dono
            'apartment_id' => ['required', Rule::exists('apartments', 'id')->whereNull('user_id')],
        ];
    }

    public function messages(): array
    {
        return [
            'apartment_id.required' => 'Escolha a fração do proprietário.',
            'apartment_id.exists' => 'Esta fração não existe ou já tem proprietário.',
        ];
    }
}