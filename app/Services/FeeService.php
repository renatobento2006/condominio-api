<?php

namespace App\Services;

use App\Models\Apartment;
use App\Models\Fee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FeeService
{
    public function createMonthlyFees(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $apartments = Apartment::all();
            $created = 0;
            $skipped = 0;
            $fees = [];

            foreach ($apartments as $apartment) {
                $fee = Fee::firstOrCreate(
                    [
                        'apartment_id' => $apartment->id,
                        'year' => $data['year'],
                        'month' => $data['month'],
                    ],
                    [
                        'value' => $data['value'],
                        'description' => sprintf('Quota de %02d/%d', $data['month'], $data['year']),
                        'status' => 'pending',
                        'amount_paid' => 0,
                    ]
                );

                if ($fee->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }

                $fees[] = $fee;
            }

            return [
                'created' => $created,
                'skipped' => $skipped,
                'fees' => collect($fees),
            ];
        });
    }

    public function pendingReport(): Collection
    {
        return Apartment::with(['fees' => function ($query) {
            $query->pending();
        }])->whereHas('fees', function ($query) {
            $query->pending();
        })->get()->map(function (Apartment $apartment) {
            $totalDebt = $apartment->fees->sum(fn (Fee $fee) => $fee->debt);

            return [
                'apartment_id' => $apartment->id,
                'door_number' => $apartment->door_number,
                'total_debt' => number_format($totalDebt, 2, '.', ''),
                'pending_fees_count' => $apartment->fees->count(),
                'fees_details' => $apartment->fees->map(fn (Fee $fee) => [
                    'id' => $fee->id,
                    'year' => $fee->year,
                    'month' => $fee->month,
                    'value' => number_format($fee->value, 2, '.', ''),
                    'amount_paid' => number_format($fee->amount_paid, 2, '.', ''),
                    'status' => $fee->status,
                    'debt' => number_format($fee->debt, 2, '.', ''),
                ]),
            ];
        });
    }

    public function pay(Fee $fee, float $amount): Fee
    {
        return DB::transaction(function () use ($fee, $amount) {
            $fee->amount_paid = min($fee->value, $fee->amount_paid + $amount);

            if ($fee->amount_paid >= $fee->value) {
                $fee->status = 'paid';
            }

            $fee->save();

            return $fee;
        });
    }
}
