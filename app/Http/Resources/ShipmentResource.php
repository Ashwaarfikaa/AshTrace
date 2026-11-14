<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => [
                'code' => $this->current_status->value,
                'label' => $this->current_status->label(),
                'is_terminal' => $this->current_status->isTerminal(),
            ],
            'customer' => [
                'id' => $this->customer_id,
                'name' => $this->customer?->name,
                'company' => $this->customer?->company_name,
            ],
            'carrier' => [
                'id' => $this->carrier_id,
                'code' => $this->carrier?->code,
                'name' => $this->carrier?->name,
                'mode' => $this->carrier?->mode,
            ],
            'route' => [
                'origin' => [
                    'id' => $this->origin_id,
                    'code' => $this->origin?->code,
                    'name' => $this->origin?->name,
                    'city' => $this->origin?->city,
                    'country' => $this->origin?->country_code,
                    'coordinates' => [
                        'lat' => (float) $this->origin?->latitude,
                        'lng' => (float) $this->origin?->longitude,
                    ],
                ],
                'destination' => [
                    'id' => $this->destination_id,
                    'code' => $this->destination?->code,
                    'name' => $this->destination?->name,
                    'city' => $this->destination?->city,
                    'country' => $this->destination?->country_code,
                    'coordinates' => [
                        'lat' => (float) $this->destination?->latitude,
                        'lng' => (float) $this->destination?->longitude,
                    ],
                ],
                'current_location' => $this->currentLocation ? [
                    'id' => $this->current_location_id,
                    'code' => $this->currentLocation->code,
                    'name' => $this->currentLocation->name,
                    'city' => $this->currentLocation->city,
                    'country' => $this->currentLocation->country_code,
                    'coordinates' => [
                        'lat' => (float) $this->currentLocation->latitude,
                        'lng' => (float) $this->currentLocation->longitude,
                    ],
                ] : null,
            ],
            'specifications' => [
                'cargo_type' => $this->cargo_type,
                'transport_mode' => $this->transport_mode->value,
                'total_weight_kg' => (float) $this->total_weight_kg,
                'total_volume_cbm' => (float) $this->total_volume_cbm,
            ],
            'schedule' => [
                'expected_departure' => $this->expected_departure?->toIso8601String(),
                'expected_arrival' => $this->expected_arrival?->toIso8601String(),
                'actual_departure' => $this->actual_departure?->toIso8601String(),
                'actual_arrival' => $this->actual_arrival?->toIso8601String(),
                'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            ],
            'delay' => [
                'is_delayed' => (bool) $this->is_delayed,
                'delay_hours' => $this->delay_hours,
                'severity' => $this->delay_severity->value,
                'reason' => $this->delay_reason,
            ],
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(fn ($item) => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'hs_code' => $item->hs_code,
                    'quantity' => $item->quantity,
                    'weight_kg' => (float) $item->weight_kg,
                    'package_type' => $item->package_type,
                ]);
            }),
            'notes' => $this->notes,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}

