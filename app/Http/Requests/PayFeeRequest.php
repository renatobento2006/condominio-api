<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayFeeRequest extends FormRequest
{
    // Só o dono do apartamento ou o admin (FeePolicy). Fica aqui e não no controlador
    // porque o authorize() corre ANTES das regras: assim um vizinho recebe 403 e não
    // um 422 com a mensagem "Só faltam X €", que revelava quanto o outro deve.
    public function authorize(): bool
    {
        return $this->user()->can('pay', $this->route('fee'));
    }

    public function rules(): array
    {
        $fee = $this->route('fee');

        $regras = ['required', 'numeric', 'min:0.01'];

        // Não se pode pagar mais do que o que falta. Uma quota já paga não tem limite aqui:
        // o controlador responde 400 com "já se encontra totalmente paga".
        if ($fee->debt > 0) {
            $regras[] = 'max:'.$fee->debt;
        }

        return ['amount_paid' => $regras];
    }

    // Nome do campo nas mensagens de erro, igual ao rótulo do formulário no React
    public function attributes(): array
    {
        return [
            'amount_paid' => 'valor a pagar',
        ];
    }

    public function messages(): array
    {
        $emFalta = number_format($this->route('fee')->debt, 2, ',', ' ');

        return [
            'amount_paid.max' => 'Só faltam '.$emFalta.' € para pagar esta quota.',
            'amount_paid.min' => 'O valor a pagar tem de ser pelo menos 0,01 €.',
        ];
    }
}
