<?php

namespace App\Services;

use App\Models\Incident;

class IncidentService
{
    public function create(array $data): Incident
    {
        return Incident::create($data);
    }
}
