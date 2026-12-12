<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIncidentRequest extends FormRequest
{
    // Só o admin chega aqui: a rota está no grupo role:admin (routes/api.php)
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:open,in_progress,resolved',
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'estado',
        ];
    }
}
