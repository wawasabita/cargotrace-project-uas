<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public function send(iterable $users, string $title, string $message, ?Shipment $shipment = null): void
    {
        foreach ($users as $user) {
            if ($user === null) {
                continue;
            }

            AppNotification::create([
                'user_id' => $user->id,
                'shipment_id' => $shipment?->id,
                'title' => $title,
                'message' => $message,
            ]);
        }
    }

    public function staff(): Collection
    {
        return User::whereIn('role', ['admin', 'operator'])->get();
    }
}
