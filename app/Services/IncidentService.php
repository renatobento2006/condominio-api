<?php

namespace App\Services;

use App\Models\Incident;

class IncidentService
{
    public function create(array $data): Incident
    {
        // O estado vai explícito: o valor por omissão da base de dados não aparece no modelo criado
        return Incident::create([...$data, 'status' => 'open']);
    }
}
