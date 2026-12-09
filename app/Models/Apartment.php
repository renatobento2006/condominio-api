<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    use HasFactory;

    protected $fillable = [
        'door_number',
        'floor',
        'user_id',
    ];

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPendingDebtAttribute(): float
    {
        return (float) $this->fees->sum(fn (Fee $fee) => $fee->debt);
    }

    public function scopeWithPendingDebt($query)
    {
        return $query->with(['fees' => fn ($query) => $query->pending()]);
    }
}