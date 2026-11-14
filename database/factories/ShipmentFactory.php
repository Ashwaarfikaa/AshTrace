<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        return [
            'shipment_number' => 'CT-'.date('Y').'-'.fake()->unique()->numerify('######'),
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'current_location_id' => $origin->id,
            'cargo_type' => fake()->words(3, true),
            'transport_mode' => TransportMode::SEA,
            'total_weight_kg' => fake()->randomFloat(2, 500, 45000),
            'total_volume_cbm' => fake()->randomFloat(2, 10, 80),
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->addDays(15),
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => 'NONE',
        ];
    }
}

