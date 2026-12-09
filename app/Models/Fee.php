<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fee extends Model
{
    use HasFactory;

    protected $fillable = [
        'apartment_id',
        'year',
        'month',
        'value',
        'description',
        'amount_paid',
        'status',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    public function apartment()
    {
        return $this->belongsTo(Apartment::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function getDebtAttribute(): float
    {
        return (float) max(0, $this->value - $this->amount_paid);
    }

    public function registerPayment(float $amount): self
    {
        $this->amount_paid = min($this->value, $this->amount_paid + $amount);

        if ($this->amount_paid >= $this->value) {
            $this->status = 'paid';
        }

        return $this;
    }
}