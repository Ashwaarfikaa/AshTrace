<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Only real customer accounts can own a shipment (prevents assigning cargo to staff/inactive users).
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'CUSTOMER')->where('is_active', true)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true), 'different:origin_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'transport_mode' => ['required', 'in:SEA,AIR,ROAD'],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Cargo items validation
            'items' => ['nullable', 'array'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight_kg' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.package_type' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            'destination_id.different' => 'Destination port/hub cannot be the same as the Origin location.',
            'expected_arrival.after' => 'Estimated arrival time must be strictly after the expected departure time.',
        ];
    }
}

