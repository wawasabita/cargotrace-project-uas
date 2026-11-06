<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->users();
        $carriers = $this->carriers();
        $locations = $this->locations();

        if (Shipment::withTrashed()->exists()) {
            return;
        }

        $operator = $users['operator'];
        $customers = [$users['c1'], $users['c2'], $users['c3']];

        foreach ($this->scenarios() as $index => $scenario) {
            $this->seedShipment($index + 1, $scenario, $operator, $customers, $carriers, $locations);
        }
    }

    private function users(): array
    {
        $rows = [
            'admin' => ['Admin CargoTrace', 'admin@cargotrace.test', Role::Admin],
            'operator' => ['Olivia Operator', 'operator@cargotrace.test', Role::Operator],
            'operator2' => ['Noah Operator', 'operator2@cargotrace.test', Role::Operator],
            'c1' => ['Acme Trading', 'customer@cargotrace.test', Role::Customer],
            'c2' => ['Borneo Exports', 'customer2@cargotrace.test', Role::Customer],
            'c3' => ['Sumatra Coffee Co.', 'customer3@cargotrace.test', Role::Customer],
        ];

        $users = [];

        User::unguarded(function () use ($rows, &$users) {
            foreach ($rows as $key => [$name, $email, $role]) {
                $users[$key] = User::updateOrCreate(
                    ['email' => $email],
                    ['name' => $name, 'password' => 'password', 'role' => $role]
                );
            }
        });

        return $users;
    }

    private function carriers(): array
    {
        $rows = [
            'NOL' => 'Nusantara Ocean Lines',
            'PFC' => 'Pacific Freight Co',
            'EAS' => 'Euro-Asia Shipping',
            'SCL' => 'Southern Cross Logistics',
            'ACE' => 'Aceh Cargo Express',
        ];

        $carriers = [];

        foreach ($rows as $code => $name) {
            $carriers[$code] = Carrier::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'contact_email' => strtolower($code).'@carrier.test', 'is_active' => true]
            );
        }

        return $carriers;
    }

    private function locations(): array
    {
        $rows = [
            'IDBLW' => ['Belawan Port', 'Medan', 'Indonesia', 3.7803, 98.6850],
            'IDKRG' => ['Krueng Geukueh Port', 'Lhokseumawe', 'Indonesia', 5.2250, 97.0470],
            'IDTPP' => ['Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1040, 106.8800],
            'SGSIN' => ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8200],
            'MYPKG' => ['Port Klang', 'Klang', 'Malaysia', 3.0000, 101.3900],
            'LKCMB' => ['Port of Colombo', 'Colombo', 'Sri Lanka', 6.9400, 79.8500],
            'EGPSD' => ['Port Said', 'Port Said', 'Egypt', 31.2600, 32.3000],
            'NLRTM' => ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 51.9500, 4.1400],
            'DEHAM' => ['Port of Hamburg', 'Hamburg', 'Germany', 53.5400, 9.9700],
            'AUSYD' => ['Port Botany', 'Sydney', 'Australia', -33.9700, 151.2200],
        ];

        $locations = [];

        foreach ($rows as $code => [$name, $city, $country, $lat, $lng]) {
            $locations[$code] = Location::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => 'port', 'city' => $city, 'country' => $country, 'latitude' => $lat, 'longitude' => $lng]
            );
        }

        return $locations;
    }

    private function scenarios(): array
    {
        return [
            ['ref' => 'PO-1001', 'status' => 'DELIVERED', 'cust' => 0, 'carrier' => 'EAS', 'from' => 'IDBLW', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => 45, 'days' => 24, 'shift' => -2, 'cargo' => 'Palm oil derivatives', 'qty' => 40, 'weight' => 18000, 'volume' => 42],
            ['ref' => 'PO-1002', 'status' => 'DELIVERED', 'cust' => 1, 'carrier' => 'SCL', 'from' => 'IDTPP', 'to' => 'AUSYD', 'via' => [], 'ago' => 30, 'days' => 12, 'shift' => 30, 'cargo' => 'Furniture', 'qty' => 120, 'weight' => 9500, 'volume' => 60],
            ['ref' => 'PO-1003', 'status' => 'DELIVERED', 'cust' => 2, 'carrier' => 'ACE', 'from' => 'IDKRG', 'to' => 'SGSIN', 'via' => [], 'ago' => 20, 'days' => 4, 'shift' => 4, 'cargo' => 'Coffee beans', 'qty' => 300, 'weight' => 21000, 'volume' => 38],
            ['ref' => 'PO-1004', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'EAS', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 'ago' => 10, 'days' => 30, 'shift' => 0, 'cargo' => 'Rubber sheets', 'qty' => 80, 'weight' => 24000, 'volume' => 55],
            ['ref' => 'PO-1005', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'NOL', 'from' => 'IDBLW', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => 14, 'days' => 24, 'shift' => 36, 'cargo' => 'Spices', 'qty' => 200, 'weight' => 12000, 'volume' => 30, 'exception' => ['WEATHER_DELAY', 'HIGH', 'OPEN', 30]],
            ['ref' => 'PO-1006', 'status' => 'IN_TRANSIT', 'cust' => 1, 'carrier' => 'PFC', 'from' => 'IDTPP', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB'], 'ago' => 12, 'days' => 28, 'shift' => 14, 'cargo' => 'Textiles', 'qty' => 500, 'weight' => 8000, 'volume' => 48, 'exception' => ['PORT_CONGESTION', 'MEDIUM', 'INVESTIGATING', 20]],
            ['ref' => 'PO-1007', 'status' => 'IN_TRANSIT', 'cust' => 2, 'carrier' => 'ACE', 'from' => 'IDKRG', 'to' => 'AUSYD', 'via' => ['SGSIN'], 'ago' => 6, 'days' => 14, 'shift' => 5, 'cargo' => 'Seafood (frozen)', 'qty' => 90, 'weight' => 15000, 'volume' => 36, 'exception' => ['CUSTOMS_HOLD', 'LOW', 'RESOLVED', 40]],
            ['ref' => 'PO-1008', 'status' => 'PICKED_UP', 'cust' => 1, 'carrier' => 'NOL', 'from' => 'IDBLW', 'to' => 'SGSIN', 'via' => [], 'ago' => 1, 'days' => 3, 'shift' => 0, 'cargo' => 'Electronics parts', 'qty' => 60, 'weight' => 3000, 'volume' => 12],
            ['ref' => 'PO-1009', 'status' => 'BOOKED', 'cust' => 2, 'carrier' => 'EAS', 'from' => 'IDTPP', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => -3, 'days' => 26, 'shift' => 0, 'cargo' => 'Handicrafts', 'qty' => 150, 'weight' => 5000, 'volume' => 25],
            ['ref' => 'PO-1010', 'status' => 'CREATED', 'cust' => 0, 'carrier' => 'ACE', 'from' => 'IDKRG', 'to' => 'MYPKG', 'via' => [], 'ago' => -6, 'days' => 3, 'shift' => 0, 'cargo' => 'Fertilizer', 'qty' => 100, 'weight' => 20000, 'volume' => 30],
            ['ref' => 'PO-1011', 'status' => 'CANCELLED', 'cust' => 1, 'carrier' => 'PFC', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => -10, 'days' => 30, 'shift' => 0, 'cargo' => 'Wood panels', 'qty' => 70, 'weight' => 14000, 'volume' => 44],
            ['ref' => 'PO-1012', 'status' => 'IN_TRANSIT', 'cust' => 2, 'carrier' => 'SCL', 'from' => 'IDTPP', 'to' => 'AUSYD', 'via' => [], 'ago' => 5, 'days' => 12, 'shift' => 8, 'cargo' => 'Ceramic tiles', 'qty' => 400, 'weight' => 22000, 'volume' => 40, 'exception' => ['DAMAGED', 'MEDIUM', 'OPEN', 18]],
            ['ref' => 'PO-1013', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'NOL', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 'ago' => 18, 'days' => 28, 'shift' => 40, 'cargo' => 'Cocoa powder', 'qty' => 110, 'weight' => 17000, 'volume' => 35, 'exception' => ['DOCUMENTATION_ISSUE', 'HIGH', 'OPEN', 50]],
        ];
    }

    private function seedShipment(int $number, array $s, User $operator, array $customers, array $carriers, array $locations): void
    {
        $now = now();
        $status = ShipmentStatus::from($s['status']);
        $origin = $locations[$s['from']];
        $destination = $locations[$s['to']];
        $nodes = array_merge([$origin], array_map(fn ($code) => $locations[$code], $s['via']), [$destination]);

        $pickup = $now->copy()->subHours((int) round($s['ago'] * 24));
        $durationHours = $s['days'] * 24;
        $expectedArrival = $pickup->copy()->addHours($durationHours);

        $shipment = (new Shipment)->forceFill([
            'shipment_number' => sprintf('CT-%s-%04d', $pickup->format('Ymd'), $number),
            'reference_number' => $s['ref'],
            'customer_id' => $customers[$s['cust']]->id,
            'carrier_id' => $carriers[$s['carrier']]->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => $s['cargo'],
            'weight_kg' => $s['weight'],
            'volume_cbm' => $s['volume'],
            'status' => ShipmentStatus::Created,
            'expected_departure_at' => $pickup,
            'expected_arrival_at' => $expectedArrival,
            'estimated_arrival_at' => $expectedArrival,
            'created_by' => $operator->id,
        ]);
        $shipment->save();

        $shipment->items()->create([
            'description' => $s['cargo'],
            'quantity' => $s['qty'],
            'weight_kg' => $s['weight'],
        ]);

        $add = function (Carbon $at, ShipmentStatus $eventStatus, string $type, $where, string $description) use ($shipment, $operator) {
            $shipment->trackingEvents()->create([
                'location_id' => $where instanceof Location ? $where->id : null,
                'created_by' => $operator->id,
                'event_type' => $type,
                'status' => $eventStatus,
                'occurred_at' => $at,
                'latitude' => is_array($where) ? $where[0] : $where->latitude,
                'longitude' => is_array($where) ? $where[1] : $where->longitude,
                'description' => $description,
                'is_exception' => false,
            ]);
        };

        $early = in_array($status, [ShipmentStatus::Created, ShipmentStatus::Booked, ShipmentStatus::Cancelled], true);
        $add($early ? $now->copy()->subDays(3) : $pickup->copy()->subDays(4), ShipmentStatus::Created, 'CREATED', $origin, 'Shipment created.');

        if ($status === ShipmentStatus::Cancelled) {
            $add($now->copy()->subHours(2), ShipmentStatus::Cancelled, 'STATUS_CHANGE', $origin, 'Shipment cancelled at customer request.');
        } elseif ($status !== ShipmentStatus::Created) {
            $add($early ? $now->copy()->subDay() : $pickup->copy()->subDays(2), ShipmentStatus::Booked, 'STATUS_CHANGE', $origin, 'Booking confirmed with carrier.');

            if (in_array($status, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::Delivered], true)) {
                $add($pickup->copy(), ShipmentStatus::PickedUp, 'STATUS_CHANGE', $origin, 'Cargo picked up.');
            }

            if (in_array($status, [ShipmentStatus::InTransit, ShipmentStatus::Delivered], true)) {
                $add($pickup->copy()->addHours(6), ShipmentStatus::InTransit, 'STATUS_CHANGE', $origin, 'Vessel departed origin port.');

                $legs = count($nodes) - 1;

                foreach ($s['via'] as $i => $code) {
                    $at = $pickup->copy()->addMinutes((int) ($durationHours * 60 * ($i + 1) / $legs));

                    if ($status === ShipmentStatus::Delivered || $at->lte($now->copy()->subHour())) {
                        $add($at, ShipmentStatus::InTransit, 'CHECKPOINT', $locations[$code], 'Passed through '.$locations[$code]->name.'.');
                    }
                }

                if ($status === ShipmentStatus::InTransit) {
                    $progress = min(($now->getTimestamp() - $pickup->getTimestamp()) / 3600 / $durationHours, 0.97);
                    $leg = min((int) floor($progress * $legs), $legs - 1);
                    $within = $progress * $legs - $leg;
                    $from = $nodes[$leg];
                    $to = $nodes[$leg + 1];

                    $add(
                        $now->copy()->subHour(),
                        ShipmentStatus::InTransit,
                        'CHECKPOINT',
                        [
                            round($from->latitude + ($to->latitude - $from->latitude) * $within, 5),
                            round($from->longitude + ($to->longitude - $from->longitude) * $within, 5),
                        ],
                        'Vessel position update.'
                    );
                }
            }

            if ($status === ShipmentStatus::Delivered) {
                $arrival = $expectedArrival->copy()->addHours($s['shift']);
                $add($arrival, ShipmentStatus::Delivered, 'STATUS_CHANGE', $destination, 'Cargo delivered at destination.');
                $shipment->actual_arrival_at = $arrival;
                $shipment->estimated_arrival_at = $arrival;
            }
        }

        if (! in_array($status, [ShipmentStatus::Delivered, ShipmentStatus::Cancelled], true)) {
            $shipment->estimated_arrival_at = $expectedArrival->copy()->addHours($s['shift']);
        }

        $shipment->status = $status;
        $shipment->save();

        app(EtaService::class)->evaluate($shipment);

        if (isset($s['exception'])) {
            [$type, $severity, $exceptionStatus, $hoursAgo] = $s['exception'];
            $detected = $now->copy()->subHours($hoursAgo);
            $where = $shipment->currentLocationEvent();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => ExceptionType::from($type),
                'severity' => Severity::from($severity),
                'status' => ExceptionStatus::from($exceptionStatus),
                'description' => 'Seeded demo exception.',
                'detected_at' => $detected,
                'resolved_at' => $exceptionStatus === 'RESOLVED' ? $detected->copy()->addHours(18) : null,
                'created_by' => $operator->id,
                'resolved_by' => $exceptionStatus === 'RESOLVED' ? $operator->id : null,
            ]);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $where?->location_id,
                'created_by' => $operator->id,
                'event_type' => 'EXCEPTION',
                'status' => $shipment->status,
                'occurred_at' => $detected,
                'latitude' => $where?->latitude,
                'longitude' => $where?->longitude,
                'description' => 'Exception opened: '.$exception->type->label().'.',
                'is_exception' => true,
            ]);
        }

        app(AuditService::class)->log($operator, 'shipment.created', $shipment, null, [
            'shipment_number' => $shipment->shipment_number,
            'seeded' => true,
        ]);
    }
}
