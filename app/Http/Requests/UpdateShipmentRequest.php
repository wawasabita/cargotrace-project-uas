<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'customer_id' => ['sometimes', 'required', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['sometimes', 'required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'transport_mode' => ['sometimes', 'required', Rule::enum(TransportMode::class)],
            'vehicle_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'voyage_number' => ['sometimes', 'nullable', 'string', 'max:40'],
            'corridor_id' => ['sometimes', 'nullable', 'exists:route_corridors,id'],
            'origin_id' => ['sometimes', 'required', 'exists:locations,id'],
            'destination_id' => ['sometimes', 'required', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:1000000'],
            'volume_cbm' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:100000'],
            'expected_departure_at' => ['sometimes', 'required', 'date'],
            'expected_arrival_at' => ['sometimes', 'required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $shipment = $this->route('shipment');

            $origin = $this->input('origin_id', $shipment->origin_id);
            $destination = $this->input('destination_id', $shipment->destination_id);

            if ((int) $origin === (int) $destination) {
                $v->errors()->add('destination_id', 'Origin and destination must be different.');
            }

            if ($v->errors()->has('expected_departure_at') || $v->errors()->has('expected_arrival_at')) {
                return;
            }

            $departure = Carbon::parse($this->input('expected_departure_at', $shipment->expected_departure_at));
            $arrival = Carbon::parse($this->input('expected_arrival_at', $shipment->expected_arrival_at));

            if ($arrival->lte($departure)) {
                $v->errors()->add('expected_arrival_at', 'Expected arrival must be after expected departure.');
            }
        });
    }
}
