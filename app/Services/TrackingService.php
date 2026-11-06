<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private EtaService $eta,
        private AuditService $audit,
        private NotificationService $notifications,
    ) {
    }

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $event = DB::transaction(function () use ($shipment, $data, $actor) {
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $current = $locked->status;

            if ($current->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => ["Shipment is {$current->value} and can no longer receive tracking events."],
                ]);
            }

            $newStatus = ! empty($data['status']) ? ShipmentStatus::from($data['status']) : null;
            $isChange = $newStatus !== null && $newStatus !== $current;

            if ($isChange && ! $current->canMoveTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid status transition: {$current->value} to {$newStatus->value}."],
                ]);
            }

            $occurredAt = Carbon::parse($data['occurred_at']);

            if ($occurredAt->gt(now()->addMinutes(5))) {
                throw ValidationException::withMessages([
                    'occurred_at' => ['Event time cannot be in the future.'],
                ]);
            }

            $latest = TrackingEvent::where('shipment_id', $locked->id)
                ->where('is_exception', false)
                ->max('occurred_at');

            if ($latest !== null && $occurredAt->lt(Carbon::parse($latest))) {
                throw ValidationException::withMessages([
                    'occurred_at' => ["Event time cannot be earlier than the latest event ({$latest})."],
                ]);
            }

            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;

            $event = $locked->trackingEvents()->create([
                'location_id' => $location?->id,
                'created_by' => $actor->id,
                'event_type' => $isChange ? 'STATUS_CHANGE' : 'CHECKPOINT',
                'status' => $newStatus ?? $current,
                'occurred_at' => $occurredAt,
                'latitude' => $data['latitude'] ?? $location?->latitude,
                'longitude' => $data['longitude'] ?? $location?->longitude,
                'description' => $data['description'] ?? null,
                'is_exception' => false,
            ]);

            if ($isChange) {
                $locked->status = $newStatus;

                if ($newStatus === ShipmentStatus::Delivered) {
                    $locked->actual_arrival_at = $occurredAt;
                    $locked->estimated_arrival_at = $occurredAt;
                }
            }

            if (! empty($data['estimated_arrival_at']) && $locked->status !== ShipmentStatus::Delivered) {
                $locked->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at']);
            }

            $locked->save();
            $this->eta->evaluate($locked);

            if ($isChange) {
                $this->audit->log($actor, 'shipment.status_changed', $locked, [
                    'status' => $current->value,
                ], [
                    'status' => $newStatus->value,
                ]);

                $this->notifications->send(
                    [$locked->customer],
                    'Shipment status updated',
                    "Shipment {$locked->shipment_number} is now {$newStatus->label()}.",
                    $locked
                );
            } else {
                $this->audit->log($actor, 'tracking.added', $locked, null, [
                    'event_id' => $event->id,
                ]);
            }

            return $event;
        });

        $shipment->refresh();

        return $event;
    }
}
