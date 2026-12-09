<?php

// Mensagens de validação em português (APP_LOCALE=pt_PT no .env).
// São estas mensagens que a API devolve nos erros 422 e que o front-end
// mostra por baixo de cada campo. As regras que não estão aqui usam o inglês.

return [
    'after_or_equal' => 'O campo :attribute tem de ser uma data igual ou posterior a :date.',
    'between' => [
        'numeric' => 'O campo :attribute tem de estar entre :min e :max.',
        'string' => 'O campo :attribute tem de ter entre :min e :max caracteres.',
    ],
    'date' => 'O campo :attribute não é uma data válida.',
    'decimal' => 'O campo :attribute tem de ter :decimal casas decimais.',
    'digits' => 'O campo :attribute tem de ter :digits algarismos.',
    'email' => 'O campo :attribute tem de ser um endereço de email válido.',
    'exists' => 'O :attribute selecionado não existe.',
    'in' => 'O valor escolhido para :attribute não é válido.',
    'integer' => 'O campo :attribute tem de ser um número inteiro.',
    'max' => [
        'numeric' => 'O campo :attribute não pode ser maior do que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'O campo :attribute tem de ser pelo menos :min.',
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute tem de ser um número.',
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute tem de ser texto.',
    'unique' => 'Este :attribute já está a ser usado.',

    // Nomes dos campos como aparecem nas mensagens (em vez de "door_number", etc.)
    'attributes' => [
        'amount_paid' => 'valor pago',
        'apartment_id' => 'apartamento',
        'date' => 'data',
        'description' => 'descrição',
        'door_number' => 'número da porta',
        'email' => 'email',
        'floor' => 'piso',
        'month' => 'mês',
        'name' => 'nome',
        'password' => 'palavra-passe',
        'title' => 'título',
        'value' => 'valor',
        'vote' => 'voto',
        'year' => 'ano',
    ],
];
