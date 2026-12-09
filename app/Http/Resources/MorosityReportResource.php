<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MorosityReportResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'apartment_id' => $this['apartment_id'],
            'door_number' => $this['door_number'],
            'total_debt' => $this['total_debt'],
            'pending_fees_count' => $this['pending_fees_count'],
            'fees_details' => $this['fees_details'],
        ];
    }
}
