<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CorridorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'transport_mode' => $this->transport_mode?->value,
            'status' => $this->status?->value,
            'advisory' => $this->advisory,
            'waypoints' => $this->waypoints ?? [],
            'extra_hours' => $this->extra_hours,
            'detour_corridor' => $this->whenLoaded('detourCorridor', fn () => $this->detourCorridor ? [
                'id' => $this->detourCorridor->id,
                'code' => $this->detourCorridor->code,
                'name' => $this->detourCorridor->name,
                'status' => $this->detourCorridor->status?->value,
            ] : null),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
