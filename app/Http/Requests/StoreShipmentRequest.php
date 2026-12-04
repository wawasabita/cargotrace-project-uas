<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:50'],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'transport_mode' => ['nullable', Rule::enum(TransportMode::class)],
            'vehicle_name' => ['nullable', 'string', 'max:100'],
            'voyage_number' => ['nullable', 'string', 'max:40'],
            'corridor_id' => ['nullable', 'exists:route_corridors,id'],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'exists:locations,id', 'different:origin_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'volume_cbm' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
