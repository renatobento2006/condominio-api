<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoteAssemblyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'apartment_id' => 'required|exists:apartments,id',
            'vote' => 'required|in:favor,contra,abstencao',
        ];
    }
}
