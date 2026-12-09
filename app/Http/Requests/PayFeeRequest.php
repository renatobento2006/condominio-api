<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount_paid' => 'required|numeric|min:0.01',
        ];
    }
}
