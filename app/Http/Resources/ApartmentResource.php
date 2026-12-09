<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ApartmentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'door_number' => $this->door_number,
            'floor' => $this->floor,
            'owner' => new UserResource($this->whenLoaded('user')),
            'pending_debt' => $this->whenLoaded('fees', function () {
                return number_format($this->fees->sum(fn ($fee) => $fee->debt), 2, '.', '');
            }),
        ];
    }
}
