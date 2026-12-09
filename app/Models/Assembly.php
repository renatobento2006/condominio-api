<?php

namespace App\Models;

use App\Models\Apartment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assembly extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'date', 'status'];

    protected $casts = [
        'date' => 'datetime',
    ];

    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    public function quorumRequired(): int
    {
        $totalApartments = Apartment::count();

        // 50% + 1: com 8 apartamentos são precisos 5 votos; com 5, são precisos 3
        return max(1, intdiv($totalApartments, 2) + 1);
    }

    public function hasQuorum(): bool
    {
        return $this->votes()->count() >= $this->quorumRequired();
    }
}