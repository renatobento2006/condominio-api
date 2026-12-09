<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AssemblyResultResource extends JsonResource
{
    // O recurso é o array devolvido por AssemblyService::results(),
    // por isso lê-se com $this['chave'] (e não $this->chave, que é para modelos).
    public function toArray($request): array
    {
        return [
            'assembly_id' => $this['assembly_id'],
            'assembly_title' => $this['assembly_title'],
            'status' => $this['status'],
            'quorum_validation' => $this['quorum_validation'],
            'results' => $this['results'],
            'fractions' => $this['fractions'],
        ];
    }
}
