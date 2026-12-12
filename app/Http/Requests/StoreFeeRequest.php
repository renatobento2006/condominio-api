<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Até ao ano seguinte: um engano (2206) criava quotas que a app não deixa apagar
            'year' => 'required|integer|digits:4|min:2024|max:'.(now()->year + 1),
            'month' => 'required|integer|between:1,12',
            'value' => 'required|decimal:0,2|min:0.01',
        ];
    }

    public function attributes(): array
    {
        return [
            'value' => 'valor por fração',
        ];
    }

    public function messages(): array
    {
        return [
            'value.decimal' => 'O valor por fração só pode ter duas casas decimais.',
            'value.min' => 'O valor por fração tem de ser pelo menos 0,01 €.',
        ];
    }
}