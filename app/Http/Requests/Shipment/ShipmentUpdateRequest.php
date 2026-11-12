<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;

class ShipmentUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $this->user()->can('update', $shipment);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'required', 'exists:carriers,id'],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'transport_mode' => ['sometimes', 'required', 'in:SEA,AIR,ROAD'],
            'total_weight_kg' => ['sometimes', 'required', 'numeric', 'min:0'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date', 'after:expected_departure'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
