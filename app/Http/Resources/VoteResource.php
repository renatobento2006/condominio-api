<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VoteResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'assembly_id' => $this->assembly_id,
            'apartment_id' => $this->apartment_id,
            'vote' => $this->vote,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
