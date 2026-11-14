<?php

namespace Database\Factories;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('?????')),
            'name' => 'Port of '.fake()->city(),
            'country_code' => strtoupper(fake()->lexify('??')),
            'city' => fake()->city(),
            'type' => LocationType::PORT,
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'timezone' => 'UTC',
            'is_active' => true,
        ];
    }
}

