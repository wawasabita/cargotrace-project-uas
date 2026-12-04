<?php

namespace App\Services;

use App\Enums\CorridorStatus;
use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\RouteCorridor;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class RouteService
{
    /**
     * Resolve effective corridor, detour fallback, polyline coordinates, and live position for a shipment.
     *
     * @param  \Illuminate\Support\Collection<int, TrackingEvent>|null  $timeline
     * @return array<string, mixed>
     */
    public function resolveShipmentRoute(Shipment $shipment, ?Collection $timeline = null): array
    {
        $shipment->loadMissing(['origin', 'destination', 'carrier', 'corridor.detourCorridor']);

        $mode = $shipment->resolvedTransportMode();
        $assigned = $shipment->corridor;
        $detour = ($assigned && $assigned->status === CorridorStatus::Blocked)
            ? $assigned->detourCorridor
            : null;
        $active = $detour ?? $assigned;
        $isDetoured = $detour !== null;

        $coordinates = $this->buildPolyline($shipment->origin, $shipment->destination, $active);
        $blockedCoordinates = $isDetoured
            ? $this->buildPolyline($shipment->origin, $shipment->destination, $assigned)
            : [];

        $points = $timeline !== null
            ? $this->timelinePoints($timeline)
            : $this->latestEventPoints($shipment);

        $current = $this->currentCoordinates($shipment, $points);

        return [
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->status->value,
            'status_label' => $shipment->status->label(),
            'transport_mode' => $mode->value,
            'transport_label' => $mode->shortLabel(),
            'vehicle_name' => $shipment->vehicle_name,
            'voyage_number' => $shipment->voyage_number,
            'carrier_name' => $shipment->carrier?->name,
            'is_delayed' => $shipment->is_delayed,
            'delay_hours' => $shipment->delay_hours,
            'is_detoured' => $isDetoured,
            'assigned_corridor' => $this->corridorSummary($assigned),
            'active_corridor' => $this->corridorSummary($active),
            'corridor_advisory' => $this->buildAdvisory($assigned, $detour),
            'origin' => $this->locationPoint($shipment->origin),
            'destination' => $this->locationPoint($shipment->destination),
            'coordinates' => $coordinates,
            'blocked_coordinates' => $blockedCoordinates,
            'points' => $points,
            'current_lat' => $current[0],
            'current_lng' => $current[1],
            'lane_index' => 0,
            'lane_count' => 1,
            'is_active' => ! $shipment->status->isTerminal(),
        ];
    }

    /**
     * Find non-cancelled sibling shipments sharing the assigned or active corridor.
     */
    public function sharedShipments(Shipment $shipment, User $user, int $limit = 8): Collection
    {
        if ($shipment->corridor_id === null) {
            return collect();
        }

        $shipment->loadMissing('corridor.detourCorridor');
        $assigned = $shipment->corridor;
        $activeId = ($assigned?->status === CorridorStatus::Blocked && $assigned->detourCorridor)
            ? $assigned->detourCorridor->id
            : $assigned?->id;

        $relatedIds = array_values(array_unique(array_filter([
            $shipment->corridor_id,
            $activeId,
        ])));

        return Shipment::query()
            ->visibleTo($user)
            ->where('id', '!=', $shipment->id)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->where(function ($q) use ($relatedIds, $activeId) {
                $q->whereIn('corridor_id', $relatedIds);
                if ($activeId !== null) {
                    $q->orWhereHas('corridor', function ($cq) use ($activeId) {
                        $cq->where('status', CorridorStatus::Blocked->value)
                            ->where('detour_corridor_id', $activeId);
                    });
                }
            })
            ->with(['carrier:id,name,code', 'origin:id,name,code', 'destination:id,name,code', 'corridor:id,code,name,status'])
            ->orderByDesc('expected_arrival_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Build global dashboard map payload with endpoint-preserving parallel lane offsets.
     *
     * @return array{shipments: array<int, array<string, mixed>>, advisories: array<int, array<string, mixed>>}
     */
    public function globalMapData(User $user): array
    {
        $shipments = Shipment::query()
            ->visibleTo($user)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->with([
                'carrier:id,name,code',
                'origin',
                'destination',
                'corridor.detourCorridor',
                'trackingEvents' => fn ($q) => $q
                    ->where('is_exception', false)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id'),
            ])
            ->orderByRaw("CASE WHEN status = 'IN_TRANSIT' THEN 0 WHEN status = 'DELIVERED' THEN 2 ELSE 1 END")
            ->orderByDesc('shipments.created_at')
            ->limit(30)
            ->get();

        $items = [];
        foreach ($shipments as $shipment) {
            $route = $this->resolveShipmentRoute($shipment);
            $activeId = $route['active_corridor']['id'] ?? null;
            $routeKey = $activeId !== null
                ? "corridor:{$activeId}"
                : "od:{$shipment->origin_id}-{$shipment->destination_id}-{$route['transport_mode']}";

            $route['route_group'] = $routeKey;
            $route['route_label'] = ($shipment->origin?->code ?? $shipment->origin?->name)
                .' -> '
                .($shipment->destination?->code ?? $shipment->destination?->name);
            $route['url'] = route('shipments.show', $shipment);
            unset($route['points']);
            $items[] = $route;
        }

        $items = $this->applyLaneOffsets($items);
        $items = $this->spreadCoLocatedMarkers($items);

        $advisories = RouteCorridor::query()
            ->with('detourCorridor:id,code,name')
            ->where('status', '!=', CorridorStatus::Active)
            ->orderByRaw("CASE WHEN status = 'BLOCKED' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (RouteCorridor $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'transport_mode' => $c->transport_mode->value,
                'transport_label' => $c->transport_mode->shortLabel(),
                'status' => $c->status->value,
                'advisory' => $c->advisory,
                'detour_name' => $c->detourCorridor?->name,
                'extra_hours' => $c->extra_hours,
            ])
            ->all();

        return [
            'shipments' => $items,
            'advisories' => $advisories,
        ];
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function buildPolyline(?Location $origin, ?Location $destination, ?RouteCorridor $corridor): array
    {
        if ($origin === null || $destination === null) {
            return [];
        }

        $points = [[(float) $origin->latitude, (float) $origin->longitude]];

        if ($corridor !== null) {
            foreach ($corridor->waypointCoordinates() as $wp) {
                $points[] = $wp;
            }
        } else {
            // Interpolate midpoints for two-point routes so lane separation remains curved.
            $points = array_merge($points, $this->interpolateMidpoints($origin, $destination));
        }

        $points[] = [(float) $destination->latitude, (float) $destination->longitude];

        $deduped = [];
        foreach ($points as $point) {
            $last = end($deduped);
            if ($last !== false && abs($last[0] - $point[0]) < 0.25 && abs($last[1] - $point[1]) < 0.25) {
                continue;
            }
            $deduped[] = $point;
        }

        if (count($deduped) === 2) {
            return [
                $deduped[0],
                [
                    round(($deduped[0][0] + $deduped[1][0]) / 2, 4),
                    round(($deduped[0][1] + $deduped[1][1]) / 2, 4),
                ],
                $deduped[1],
            ];
        }

        return $deduped;
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function interpolateMidpoints(Location $origin, Location $destination): array
    {
        $steps = [0.25, 0.5, 0.75];
        $points = [];

        foreach ($steps as $t) {
            $points[] = [
                round($origin->latitude + ($destination->latitude - $origin->latitude) * $t, 4),
                round($origin->longitude + ($destination->longitude - $origin->longitude) * $t, 4),
            ];
        }

        return $points;
    }

    /**
     * Offset parallel lines smoothly so shared corridors stay visually separated while port endpoints remain exact.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function applyLaneOffsets(array $items): array
    {
        $groups = [];
        foreach ($items as $idx => $item) {
            $groups[$item['route_group']][] = $idx;
        }

        foreach ($groups as $indices) {
            $count = count($indices);
            if ($count <= 1) {
                continue;
            }

            foreach ($indices as $position => $idx) {
                $lane = $position - ($count - 1) / 2;
                $items[$idx]['lane_index'] = $position + 1;
                $items[$idx]['lane_count'] = $count;
                $items[$idx]['coordinates'] = $this->offsetPolyline($items[$idx]['coordinates'], $lane);
            }
        }

        return $items;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $coords
     * @return array<int, array{0: float, 1: float}>
     */
    private function offsetPolyline(array $coords, float $lane): array
    {
        $n = count($coords);
        if ($n < 3 || abs($lane) < 0.001) {
            return $coords;
        }

        $result = [];
        $stepDeg = 0.45;

        for ($i = 0; $i < $n; $i++) {
            if ($i === 0 || $i === $n - 1) {
                $result[] = $coords[$i];
                continue;
            }

            $prev = $coords[$i - 1];
            $next = $coords[$i + 1];
            $dlng = $next[1] - $prev[1];
            $dlat = $next[0] - $prev[0];
            $len = hypot($dlng, $dlat);

            if ($len < 0.001) {
                $result[] = $coords[$i];
                continue;
            }

            $weight = sin(M_PI * ($i / ($n - 1)));
            $mag = $lane * $stepDeg * $weight;
            $nlat = $dlng / $len;
            $nlng = -$dlat / $len;

            $result[] = [
                round($coords[$i][0] + $nlat * $mag, 4),
                round($coords[$i][1] + $nlng * $mag, 4),
            ];
        }

        return $result;
    }

    /**
     * Fan out co-located stationary markers slightly so multiple vessels docked at the same hub stay clickable.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function spreadCoLocatedMarkers(array $items): array
    {
        $buckets = [];
        foreach ($items as $idx => $item) {
            if ($item['current_lat'] === null || $item['current_lng'] === null) {
                continue;
            }
            $key = round((float) $item['current_lat'], 1).':'.round((float) $item['current_lng'], 1);
            $buckets[$key][] = $idx;
        }

        foreach ($buckets as $indices) {
            $count = count($indices);
            if ($count <= 1) {
                continue;
            }

            $radius = 0.22;
            foreach ($indices as $k => $idx) {
                $angle = (2 * M_PI * $k) / $count;
                $items[$idx]['current_lat'] = round($items[$idx]['current_lat'] + sin($angle) * $radius, 4);
                $items[$idx]['current_lng'] = round($items[$idx]['current_lng'] + cos($angle) * $radius, 4);
            }
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timelinePoints(Collection $timeline): array
    {
        return $timeline
            ->filter(fn (TrackingEvent $e) => $e->latitude !== null && $e->longitude !== null && ! $e->is_exception)
            ->map(fn (TrackingEvent $e) => [
                'lat' => $e->latitude,
                'lng' => $e->longitude,
                'status' => $e->status?->label(),
                'time' => $e->occurred_at->format('Y-m-d H:i').' UTC',
                'location' => $e->location?->name,
                'description' => $e->description,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestEventPoints(Shipment $shipment): array
    {
        $event = $shipment->relationLoaded('trackingEvents')
            ? $shipment->trackingEvents->first()
            : $shipment->currentLocationEvent();

        if ($event === null || $event->latitude === null || $event->longitude === null) {
            return [];
        }

        return [[
            'lat' => $event->latitude,
            'lng' => $event->longitude,
            'status' => $event->status?->label(),
            'time' => $event->occurred_at->format('Y-m-d H:i').' UTC',
            'location' => null,
            'description' => null,
        ]];
    }

    /**
     * @param  array<int, array<string, mixed>>  $points
     * @return array{0: ?float, 1: ?float}
     */
    private function currentCoordinates(Shipment $shipment, array $points): array
    {
        if ($points !== []) {
            $last = end($points);

            return [(float) $last['lat'], (float) $last['lng']];
        }

        if ($shipment->status === ShipmentStatus::Delivered && $shipment->destination !== null) {
            return [(float) $shipment->destination->latitude, (float) $shipment->destination->longitude];
        }

        if ($shipment->origin !== null) {
            return [(float) $shipment->origin->latitude, (float) $shipment->origin->longitude];
        }

        return [null, null];
    }

    private function locationPoint(?Location $location): ?array
    {
        if ($location === null) {
            return null;
        }

        return [
            'name' => $location->name,
            'code' => $location->code,
            'lat' => (float) $location->latitude,
            'lng' => (float) $location->longitude,
        ];
    }

    private function corridorSummary(?RouteCorridor $corridor): ?array
    {
        if ($corridor === null) {
            return null;
        }

        return [
            'id' => $corridor->id,
            'code' => $corridor->code,
            'name' => $corridor->name,
            'status' => $corridor->status->value,
            'status_label' => $corridor->status->label(),
            'advisory' => $corridor->advisory,
            'extra_hours' => $corridor->extra_hours,
        ];
    }

    private function buildAdvisory(?RouteCorridor $assigned, ?RouteCorridor $detour): ?string
    {
        if ($assigned === null) {
            return null;
        }

        if ($assigned->status === CorridorStatus::Blocked) {
            $reason = $assigned->advisory ?: 'corridor unavailable';
            if ($detour !== null) {
                $extra = $detour->extra_hours > 0 ? " (+{$detour->extra_hours}h transit)" : '';

                return "{$assigned->name} blocked ({$reason}). Rerouted via {$detour->name}{$extra}.";
            }

            return "{$assigned->name} blocked ({$reason}).";
        }

        if ($assigned->status === CorridorStatus::Restricted) {
            $reason = $assigned->advisory ?: 'active operational restrictions';

            return "{$assigned->name} restricted ({$reason}).";
        }

        return null;
    }
}
