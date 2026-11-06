<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
    ) {
    }

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = $shipment->exceptions()->create([
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ExceptionStatus::Open,
                'description' => $data['description'] ?? null,
                'detected_at' => now(),
                'created_by' => $actor->id,
            ]);

            $where = $shipment->currentLocationEvent();
            $note = 'Exception opened: '.$exception->type->label().'.';

            if (! empty($data['description'])) {
                $note .= ' '.$data['description'];
            }

            $shipment->trackingEvents()->create([
                'location_id' => $where?->location_id,
                'created_by' => $actor->id,
                'event_type' => 'EXCEPTION',
                'status' => $shipment->status,
                'occurred_at' => now(),
                'latitude' => $where?->latitude,
                'longitude' => $where?->longitude,
                'description' => $note,
                'is_exception' => true,
            ]);

            $this->audit->log($actor, 'exception.opened', $exception, null, [
                'shipment_id' => $shipment->id,
                'type' => $exception->type->value,
                'severity' => $exception->severity->value,
            ]);

            $recipients = collect([$shipment->customer])->merge($this->notifications->staff())->unique('id');

            $this->notifications->send(
                $recipients,
                'Exception reported',
                "Shipment {$shipment->shipment_number}: {$exception->type->label()} ({$exception->severity->value}).",
                $shipment
            );

            return $exception;
        });
    }

    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            if ($exception->status === ExceptionStatus::Resolved) {
                throw ValidationException::withMessages([
                    'status' => ['This exception is already resolved and can no longer be changed.'],
                ]);
            }

            $new = ExceptionStatus::from($data['status']);

            if ($new !== $exception->status && ! $exception->status->canMoveTo($new)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid exception status transition: {$exception->status->value} to {$new->value}."],
                ]);
            }

            $old = [
                'status' => $exception->status->value,
                'severity' => $exception->severity->value,
            ];

            if (! empty($data['severity'])) {
                $exception->severity = $data['severity'];
            }

            if (array_key_exists('description', $data) && $data['description'] !== null) {
                $exception->description = $data['description'];
            }

            $statusChanged = $new !== $exception->status;
            $exception->status = $new;

            if ($new === ExceptionStatus::Resolved) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $this->audit->log($actor, 'exception.updated', $exception, $old, [
                'status' => $exception->status->value,
                'severity' => $exception->severity->value,
            ]);

            if ($statusChanged) {
                $shipment = $exception->shipment;

                $this->notifications->send(
                    [$shipment->customer],
                    'Exception updated',
                    "Shipment {$shipment->shipment_number}: {$exception->type->label()} is now {$new->value}.",
                    $shipment
                );
            }

            return $exception;
        });
    }
}
