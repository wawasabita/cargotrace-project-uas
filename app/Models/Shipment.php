<?php

namespace App\Models;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference_number', 'customer_id', 'carrier_id', 'transport_mode', 'vehicle_name', 'voyage_number',
        'corridor_id', 'origin_id', 'destination_id',
        'cargo_type', 'weight_kg', 'volume_cbm', 'expected_departure_at', 'expected_arrival_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'transport_mode' => TransportMode::class,
            'delay_severity' => Severity::class,
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'is_delayed' => 'boolean',
            'delay_hours' => 'float',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function corridor(): BelongsTo
    {
        return $this->belongsTo(RouteCorridor::class, 'corridor_id');
    }

    public function resolvedTransportMode(): TransportMode
    {
        return $this->transport_mode ?? TransportMode::Sea;
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    public function currentLocationEvent(): ?TrackingEvent
    {
        return $this->trackingEvents()
            ->where('is_exception', false)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();
    }

    public function currentLocation(): ?array
    {
        $event = $this->currentLocationEvent();

        if ($event === null) {
            return null;
        }

        return [
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'location' => $event->location?->name,
            'status' => $event->status?->value,
            'as_of' => $event->occurred_at->toIso8601String(),
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('shipments.customer_id', $user->id) : $query;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(function (Builder $w) use ($term) {
                    $w->where('shipment_number', 'like', "%{$term}%")
                        ->orWhere('reference_number', 'like', "%{$term}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['transport_mode'] ?? null, fn (Builder $q, $v) => $q->where('transport_mode', $v))
            ->when($filters['carrier_id'] ?? null, fn (Builder $q, $v) => $q->where('carrier_id', $v))
            ->when($filters['origin_id'] ?? null, fn (Builder $q, $v) => $q->where('origin_id', $v))
            ->when($filters['destination_id'] ?? null, fn (Builder $q, $v) => $q->where('destination_id', $v))
            ->when($filters['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure_at', '<=', $v))
            ->when(
                isset($filters['delayed']) && $filters['delayed'] !== '',
                fn (Builder $q) => $q->where('is_delayed', (bool) $filters['delayed'])
            );
    }

    public function scopeSorted(Builder $query, ?string $column, ?string $direction): Builder
    {
        $allowed = [
            'shipment_number', 'status', 'expected_departure_at',
            'expected_arrival_at', 'delay_hours', 'created_at',
        ];

        $column = in_array($column, $allowed, true) ? $column : 'created_at';
        $direction = strtolower((string) $direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column, $direction)->orderBy('id', 'desc');
    }
}
