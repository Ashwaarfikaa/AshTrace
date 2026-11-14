<?php

namespace App\Http\Requests\Tracking;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrackingEventStoreRequest extends FormRequest
{
    /** Only Admin/Operator may record milestones, and only on active shipments. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(ShipmentStatus::class)],
            'event_timestamp' => ['required', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'estimated_arrival' => ['nullable', 'date', 'after:event_timestamp'],
            'description' => ['required', 'string', 'max:1000'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'A valid milestone status code is required.',
            'description.required' => 'Please describe the tracking checkpoint.',
            'estimated_arrival.after' => 'The updated ETA must be later than the event time.',
            'latitude.required_with' => 'Latitude and longitude must be provided together.',
            'longitude.required_with' => 'Latitude and longitude must be provided together.',
        ];
    }
}
