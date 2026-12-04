<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        private AuditService $audit,
        private EtaService $eta,
        private NotificationService $notifications,
    ) {
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $shipment = new Shipment(Arr::except($data, ['items']));
            $shipment->transport_mode ??= TransportMode::Sea;
            $shipment->shipment_number = $this->generateNumber();
            $shipment->status = ShipmentStatus::Created;
            $shipment->estimated_arrival_at = $shipment->expected_arrival_at;
            $shipment->created_by = $actor->id;
            $shipment->save();

            foreach ($data['items'] ?? [] as $item) {
                $shipment->items()->create(Arr::only($item, ['description', 'quantity', 'weight_kg']));
            }

            $origin = $shipment->origin;

            $shipment->trackingEvents()->create([
                'location_id' => $origin->id,
                'created_by' => $actor->id,
                'event_type' => 'CREATED',
                'status' => ShipmentStatus::Created,
                'occurred_at' => now(),
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Shipment created.',
            ]);

            $this->audit->log($actor, 'shipment.created', $shipment, null, [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $shipment->customer_id,
                'carrier_id' => $shipment->carrier_id,
            ]);

            $this->notifications->send(
                [$shipment->customer],
                'Shipment created',
                "Shipment {$shipment->shipment_number} has been created.",
                $shipment
            );

            return $shipment;
        });
    }

    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment->fill(Arr::except($data, ['items']));
            $dirty = $shipment->getDirty();

            if ($dirty === []) {
                return $shipment;
            }

            $old = Arr::only($shipment->getOriginal(), array_keys($dirty));
            $shipment->save();

            if (array_key_exists('expected_arrival_at', $dirty)) {
                $this->eta->evaluate($shipment);
            }

            $this->audit->log($actor, 'shipment.updated', $shipment, $old, $dirty);

            return $shipment;
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log($actor, 'shipment.deleted', $shipment, [
                'shipment_number' => $shipment->shipment_number,
                'status' => $shipment->status->value,
            ]);

            $shipment->delete();
        });
    }

    private function generateNumber(): string
    {
        do {
            $number = 'CT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Shipment::withTrashed()->where('shipment_number', $number)->exists());

        return $number;
    }
}
