<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array {
    return [
        'year' => 'required|integer|digits:4|min:2024', 
        'month' => 'required|integer|between:1,12',
        'value' => 'required|decimal:0,2|min:0.01', 
    ];
}
}