<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function metrics(User $user): array
    {
        $base = fn () => Shipment::query()->visibleTo($user);

        $counts = $base()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $byStatus = [];
        foreach (ShipmentStatus::values() as $status) {
            $byStatus[$status] = (int) ($counts[$status] ?? 0);
        }

        $total = array_sum($byStatus);
        $active = $total - $byStatus['CANCELLED'];
        $delayed = $base()->where('is_delayed', true)->count();
        $withExceptions = $base()->has('exceptions')->count();
        $deliveredOnTime = $base()->where('status', 'DELIVERED')->where('is_delayed', false)->count();
        $avgDelay = $base()->where('is_delayed', true)->avg('delay_hours');

        $visible = fn (Builder $q) => $q->visibleTo($user);

        $openExceptions = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->whereHas('shipment', $visible)
            ->count();

        $resolved = ShipmentException::whereNotNull('resolved_at')
            ->whereHas('shipment', $visible)
            ->get(['detected_at', 'resolved_at']);

        $avgResolution = $resolved->isEmpty()
            ? null
            : round($resolved->avg(fn ($e) => ($e->resolved_at->getTimestamp() - $e->detected_at->getTimestamp()) / 3600), 1);

        $byCarrier = $base()
            ->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->select('carriers.name', DB::raw('count(*) as total'))
            ->groupBy('carriers.name')
            ->orderByDesc('total')
            ->pluck('total', 'name')
            ->all();

        $recent = $base()
            ->with(['origin:id,name', 'destination:id,name'])
            ->latest('shipments.created_at')
            ->limit(6)
            ->get()
            ->map(fn (Shipment $s) => [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->status->value,
                'transport_mode' => $s->resolvedTransportMode()->value,
                'transport_label' => $s->resolvedTransportMode()->shortLabel(),
                'vehicle_name' => $s->vehicle_name,
                'route' => $s->origin->name.' to '.$s->destination->name,
                'is_delayed' => $s->is_delayed,
                'delay_severity' => $s->delay_severity?->value,
            ])
            ->all();

        $percent = fn (int $part, int $whole) => $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
        $delivered = $byStatus['DELIVERED'];

        return [
            'totals' => [
                'shipments' => $total,
                'in_transit' => $byStatus['IN_TRANSIT'],
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $openExceptions,
            ],
            'rates' => [
                'delay_rate_percent' => $percent($delayed, $active),
                'exception_rate_percent' => $percent($withExceptions, $active),
                'on_time_delivery_rate_percent' => $percent($deliveredOnTime, $delivered),
            ],
            'averages' => [
                'delay_hours' => $avgDelay === null ? null : round((float) $avgDelay, 1),
                'exception_resolution_hours' => $avgResolution,
            ],
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
            'recent_shipments' => $recent,
        ];
    }
}
