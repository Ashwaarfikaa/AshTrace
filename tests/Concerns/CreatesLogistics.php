<?php

namespace Tests\Concerns;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** Shared fixtures: one user per role, a carrier and two geocoded locations. */
trait CreatesLogistics
{
    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected User $otherCustomer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUpLogistics(): void
    {
        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer = User::factory()->customer()->create(['name' => 'Customer One']);
        $this->otherCustomer = User::factory()->customer()->create(['name' => 'Customer Two']);
        $this->carrier = Carrier::factory()->create();
        $this->origin = Location::factory()->create(['code' => 'IDTPP', 'latitude' => -6.1038890, 'longitude' => 106.8822220]);
        $this->destination = Location::factory()->create(['code' => 'NLRTM', 'latitude' => 51.95, 'longitude' => 4.133333]);
    }

    protected function makeShipment(array $overrides = []): Shipment
    {
        return Shipment::factory()->create(array_merge([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'current_location_id' => $this->origin->id,
            'current_status' => ShipmentStatus::BOOKED,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(14),
        ], $overrides));
    }

    protected function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'status' => 'PICKED_UP',
            'event_timestamp' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
            'location_id' => $this->origin->id,
            'description' => 'Cargo loaded at terminal.',
        ], $overrides);
    }

    protected function bearer(User $user): void
    {
        Sanctum::actingAs($user);
    }
}
