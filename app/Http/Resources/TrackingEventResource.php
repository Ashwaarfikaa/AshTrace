<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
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
            'status' => [
                'code' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'event_type' => $this->event_type->value,
            'event_timestamp' => $this->event_timestamp->toIso8601String(),
            'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            'event_timestamp_formatted' => $this->event_timestamp->format('Y-m-d H:i:s').' UTC',
            'location' => [
                'id' => $this->location_id,
                'name' => $this->location_name,
                'coordinates' => [
                    'lat' => $this->latitude !== null ? (float) $this->latitude : null,
                    'lng' => $this->longitude !== null ? (float) $this->longitude : null,
                ],
            ],
            'description' => $this->description,
            // Internal operational remarks are hidden from customers.
            'remarks' => $request->user()?->canManageOperations() ? $this->remarks : null,
            'is_exception' => $this->isException(),
            'exception_id' => $this->exception_id,
            'recorded_by' => [
                'id' => $this->created_by,
                'name' => $this->creator?->name,
                'role' => $this->creator?->role?->value,
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

