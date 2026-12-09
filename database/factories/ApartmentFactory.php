<?php

namespace Database\Factories;

use App\Models\Apartment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apartment>
 */
class ApartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'door_number' => $this->faker->buildingNumber(),
            'floor' => $this->faker->numberBetween(0, 10),
            'user_id' => null, // Começa sem dono ou podes associar um user se preferires
        ];
    }
}
