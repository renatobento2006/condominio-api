<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AssemblyResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'date' => $this->date?->toDateTimeString(),
            'status' => $this->status,
            // Só aparece quando o controller usa withCount/loadCount('votes')
            'votes_count' => $this->whenCounted('votes'),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
