<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'reference_number' => $this->reference_number,
            'status' => $this->status->value,
            'allowed_next_statuses' => array_map(fn ($s) => $s->value, $this->status->allowedNext()),
            'transport_mode' => $this->resolvedTransportMode()->value,
            'transport_label' => $this->resolvedTransportMode()->label(),
            'vehicle_name' => $this->vehicle_name,
            'voyage_number' => $this->voyage_number,
            'cargo_type' => $this->cargo_type,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,
            'expected_departure_at' => $this->expected_departure_at?->toIso8601String(),
            'expected_arrival_at' => $this->expected_arrival_at?->toIso8601String(),
            'estimated_arrival_at' => $this->estimated_arrival_at?->toIso8601String(),
            'actual_arrival_at' => $this->actual_arrival_at?->toIso8601String(),
            'delay' => [
                'is_delayed' => $this->is_delayed,
                'hours' => $this->delay_hours,
                'severity' => $this->delay_severity?->value,
            ],
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'corridor' => $this->whenLoaded('corridor', fn () => $this->corridor ? new CorridorResource($this->corridor) : null),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'weight_kg' => $item->weight_kg,
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
