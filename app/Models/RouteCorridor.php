<?php

namespace App\Models;

use App\Enums\CorridorStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteCorridor extends Model
{
    protected $fillable = [
        'code',
        'name',
        'transport_mode',
        'status',
        'advisory',
        'waypoints',
        'detour_corridor_id',
        'extra_hours',
    ];

    protected function casts(): array
    {
        return [
            'transport_mode' => TransportMode::class,
            'status' => CorridorStatus::class,
            'waypoints' => 'array',
            'extra_hours' => 'float',
        ];
    }

    public function detourCorridor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'detour_corridor_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'corridor_id');
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    public function waypointCoordinates(): array
    {
        $points = [];
        foreach ((array) $this->waypoints as $point) {
            if (! is_array($point) || ! isset($point['lat'], $point['lng'])) {
                continue;
            }
            $points[] = [(float) $point['lat'], (float) $point['lng']];
        }

        return $points;
    }
}
