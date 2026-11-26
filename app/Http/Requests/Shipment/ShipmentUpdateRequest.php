<?php

namespace App\Http\Requests\Shipment;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ShipmentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'transport_mode' => ['sometimes', 'required', 'in:SEA,AIR,ROAD'],
            'total_weight_kg' => ['sometimes', 'required', 'numeric', 'min:0'],
            'total_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['sometimes', 'array'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight_kg' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
            'items.*.package_type' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Arrival must be after departure, comparing against the stored value when only one of the two is sent.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['expected_departure', 'expected_arrival'])) {
                return;
            }

            $shipment = $this->route('shipment');
            $departure = Carbon::parse($this->input('expected_departure', $shipment->expected_departure));
            $arrival = Carbon::parse($this->input('expected_arrival', $shipment->expected_arrival));

            if ($arrival->lessThanOrEqualTo($departure)) {
                $validator->errors()->add('expected_arrival', 'Estimated arrival time must be strictly after the expected departure time.');
            }
        }];
    }
}
