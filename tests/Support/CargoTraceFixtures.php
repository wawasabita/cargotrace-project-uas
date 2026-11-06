<?php

namespace Tests\Support;

use App\Enums\Role;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Str;

trait CargoTraceFixtures
{
    protected function makeUser(Role $role = Role::Customer, array $attributes = []): User
    {
        return User::unguarded(fn () => User::create(array_merge([
            'name' => ucfirst($role->value).' '.Str::random(4),
            'email' => Str::lower(Str::random(10)).'@example.test',
            'password' => 'password',
            'role' => $role,
        ], $attributes)));
    }

    protected function makeCarrier(array $attributes = []): Carrier
    {
        return Carrier::create(array_merge([
            'name' => 'Carrier '.Str::random(6),
            'code' => strtoupper(Str::random(5)),
            'is_active' => true,
        ], $attributes));
    }

    protected function makeLocation(array $attributes = []): Location
    {
        return Location::create(array_merge([
            'name' => 'Port '.Str::random(6),
            'code' => strtoupper(Str::random(5)),
            'type' => 'port',
            'city' => 'Test City',
            'country' => 'Testland',
            'latitude' => 1.2644,
            'longitude' => 103.82,
        ], $attributes));
    }

    protected function makeShipment(?User $customer = null, array $overrides = []): Shipment
    {
        $customer ??= $this->makeUser();

        $shipment = (new Shipment)->forceFill(array_merge([
            'shipment_number' => 'CT-TEST-'.strtoupper(Str::random(6)),
            'customer_id' => $customer->id,
            'carrier_id' => $this->makeCarrier()->id,
            'origin_id' => $this->makeLocation()->id,
            'destination_id' => $this->makeLocation(['latitude' => 51.95, 'longitude' => 4.14])->id,
            'cargo_type' => 'General cargo',
            'weight_kg' => 1000,
            'volume_cbm' => 10,
            'status' => ShipmentStatus::Created,
            'expected_departure_at' => now()->subDays(2),
            'expected_arrival_at' => now()->addDays(10),
            'estimated_arrival_at' => now()->addDays(10),
        ], $overrides));

        $shipment->save();

        return $shipment;
    }

    protected function shipmentPayload(User $customer, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'carrier_id' => $this->makeCarrier()->id,
            'origin_id' => $this->makeLocation()->id,
            'destination_id' => $this->makeLocation()->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 500,
            'volume_cbm' => 8.5,
            'expected_departure_at' => now()->addDay()->toDateTimeString(),
            'expected_arrival_at' => now()->addDays(15)->toDateTimeString(),
            'items' => [
                ['description' => 'Laptops', 'quantity' => 20, 'weight_kg' => 40],
            ],
        ], $overrides);
    }
}
