<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FeeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'apartment_id' => $this->apartment_id,
            'year' => $this->year,
            'month' => $this->month,
            'value' => number_format($this->value, 2, '.', ''),
            'description' => $this->description,
            'amount_paid' => number_format($this->amount_paid, 2, '.', ''),
            'status' => $this->status,
            'debt' => number_format($this->debt, 2, '.', ''),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
