<?php

namespace Database\Seeders;

use App\Enums\CorridorStatus;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\RouteCorridor;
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
        $corridors = $this->corridors();

        if (Shipment::withTrashed()->exists()) {
            return;
        }

        $operator = $users['operator'];
        $customers = [$users['c1'], $users['c2'], $users['c3']];

        foreach ($this->scenarios() as $index => $scenario) {
            $this->seedShipment($index + 1, $scenario, $operator, $customers, $carriers, $locations, $corridors);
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
            'IDBLW' => ['Belawan Port', 'Medan', 'Indonesia', 3.7803, 98.6850, 'port'],
            'IDKRG' => ['Krueng Geukueh Port', 'Lhokseumawe', 'Indonesia', 5.2250, 97.0470, 'port'],
            'IDTPP' => ['Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1040, 106.8800, 'port'],
            'SGSIN' => ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8200, 'port'],
            'MYPKG' => ['Port Klang', 'Klang', 'Malaysia', 3.0000, 101.3900, 'port'],
            'LKCMB' => ['Port of Colombo', 'Colombo', 'Sri Lanka', 6.9400, 79.8500, 'port'],
            'EGPSD' => ['Port Said', 'Port Said', 'Egypt', 31.2600, 32.3000, 'port'],
            'NLRTM' => ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 51.9500, 4.1400, 'port'],
            'DEHAM' => ['Port of Hamburg', 'Hamburg', 'Germany', 53.5400, 9.9700, 'port'],
            'AUSYD' => ['Port Botany', 'Sydney', 'Australia', -33.9700, 151.2200, 'port'],
            'CGK_AIR' => ['Soekarno-Hatta Cargo Terminal', 'Tangerang', 'Indonesia', -6.1256, 106.6558, 'airport'],
            'DXB_AIR' => ['Dubai World Central Cargo', 'Dubai', 'UAE', 24.8964, 55.1614, 'airport'],
            'FRA_AIR' => ['Frankfurt CargoCity South', 'Frankfurt', 'Germany', 50.0379, 8.5622, 'airport'],
            'AMS_AIR' => ['Schiphol Cargo Apron', 'Amsterdam', 'Netherlands', 52.3086, 4.7639, 'airport'],
        ];

        $locations = [];

        foreach ($rows as $code => [$name, $city, $country, $lat, $lng, $type]) {
            $locations[$code] = Location::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'city' => $city, 'country' => $country, 'latitude' => $lat, 'longitude' => $lng]
            );
        }

        return $locations;
    }

    private function corridors(): array
    {
        $cape = RouteCorridor::updateOrCreate(
            ['code' => 'SEA_EU_CAPE'],
            [
                'name' => 'Cape of Good Hope Diversion',
                'transport_mode' => TransportMode::Sea,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 72,
                'waypoints' => [
                    ['lat' => 1.2644, 'lng' => 103.8200, 'label' => 'Singapore Strait'],
                    ['lat' => -6.0500, 'lng' => 105.4000, 'label' => 'Sunda Approach'],
                    ['lat' => -20.5000, 'lng' => 72.0000, 'label' => 'Indian Ocean'],
                    ['lat' => -35.0500, 'lng' => 20.0000, 'label' => 'Cape Agulhas'],
                    ['lat' => 14.5000, 'lng' => -18.2000, 'label' => 'West Atlantic'],
                    ['lat' => 35.9500, 'lng' => -5.6000, 'label' => 'Strait of Gibraltar'],
                    ['lat' => 46.5000, 'lng' => -6.5000, 'label' => 'Bay of Biscay'],
                ],
            ]
        );

        $airGulf = RouteCorridor::updateOrCreate(
            ['code' => 'AIR_EU_GULF'],
            [
                'name' => 'Asia-Europe Southern Airway',
                'transport_mode' => TransportMode::Air,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 6,
                'waypoints' => [
                    ['lat' => 12.5000, 'lng' => 84.0000, 'label' => 'Bay of Bengal Airway'],
                    ['lat' => 24.8964, 'lng' => 55.1614, 'label' => 'Dubai DWC Transit'],
                    ['lat' => 35.5000, 'lng' => 28.0000, 'label' => 'Eastern Mediterranean'],
                    ['lat' => 46.8000, 'lng' => 10.5000, 'label' => 'Alpine Air Corridor'],
                ],
            ]
        );

        $definitions = [
            'SEA_EU_SUEZ' => [
                'name' => 'Asia-Europe Suez Maritime Lane',
                'transport_mode' => TransportMode::Sea,
                'status' => CorridorStatus::Restricted,
                'advisory' => 'Red Sea maritime convoy advisory (+18h buffer recommended).',
                'detour_corridor_id' => $cape->id,
                'extra_hours' => 18,
                'waypoints' => [
                    ['lat' => 1.2644, 'lng' => 103.8200, 'label' => 'Singapore'],
                    ['lat' => 6.9400, 'lng' => 79.8500, 'label' => 'Colombo'],
                    ['lat' => 12.6000, 'lng' => 44.5000, 'label' => 'Gulf of Aden'],
                    ['lat' => 31.2600, 'lng' => 32.3000, 'label' => 'Suez Canal'],
                    ['lat' => 36.9000, 'lng' => 13.5000, 'label' => 'Sicily Strait'],
                    ['lat' => 35.9500, 'lng' => -5.6000, 'label' => 'Gibraltar'],
                ],
            ],
            'SEA_AU_SUNDA' => [
                'name' => 'Sunda-Australia Sea Lane',
                'transport_mode' => TransportMode::Sea,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 0,
                'waypoints' => [
                    ['lat' => -6.0500, 'lng' => 105.6000, 'label' => 'Sunda Strait'],
                    ['lat' => -12.2000, 'lng' => 124.5000, 'label' => 'Timor Sea'],
                    ['lat' => -24.0000, 'lng' => 154.5000, 'label' => 'Coral Sea'],
                ],
            ],
            'MALACCA_FEEDER' => [
                'name' => 'Malacca Strait Feeder Lane',
                'transport_mode' => TransportMode::Sea,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 0,
                'waypoints' => [
                    ['lat' => 4.1500, 'lng' => 99.1000, 'label' => 'Malacca North'],
                    ['lat' => 3.0000, 'lng' => 101.3900, 'label' => 'Port Klang'],
                ],
            ],
            'AIR_EU_NORTH' => [
                'name' => 'Asia-Europe Northern FIR Airway',
                'transport_mode' => TransportMode::Air,
                'status' => CorridorStatus::Blocked,
                'advisory' => 'Northern FIR NOTAM closure; auto-routed via Southern Gulf airway.',
                'detour_corridor_id' => $airGulf->id,
                'extra_hours' => 6,
                'waypoints' => [
                    ['lat' => 25.0000, 'lng' => 102.7000, 'label' => 'Kunming FIR'],
                    ['lat' => 43.2500, 'lng' => 76.9500, 'label' => 'Almaty FIR'],
                    ['lat' => 55.2000, 'lng' => 22.0000, 'label' => 'Baltic FIR'],
                ],
            ],
            'LAND_SUMATRA_A1' => [
                'name' => 'Trans-Sumatra Eastern Highway',
                'transport_mode' => TransportMode::Land,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 0,
                'waypoints' => [
                    ['lat' => 3.9500, 'lng' => 98.4500, 'label' => 'Binjai Freight Gate'],
                    ['lat' => 4.4700, 'lng' => 97.9600, 'label' => 'Langsa Checkpoint'],
                    ['lat' => 5.1000, 'lng' => 97.2500, 'label' => 'Lhokseumawe Approach'],
                ],
            ],
            'MULTI_EU_HUB' => [
                'name' => 'Maritime + Benelux Inland Feeder',
                'transport_mode' => TransportMode::Multimodal,
                'status' => CorridorStatus::Active,
                'advisory' => null,
                'detour_corridor_id' => null,
                'extra_hours' => 0,
                'waypoints' => [
                    ['lat' => 1.2644, 'lng' => 103.8200, 'label' => 'Singapore Hub'],
                    ['lat' => 6.9400, 'lng' => 79.8500, 'label' => 'Colombo Transshipment'],
                    ['lat' => 31.2600, 'lng' => 32.3000, 'label' => 'Suez Canal'],
                    ['lat' => 51.9500, 'lng' => 4.1400, 'label' => 'Rotterdam Rail Transfer'],
                ],
            ],
        ];

        $corridors = [
            'SEA_EU_CAPE' => $cape,
            'AIR_EU_GULF' => $airGulf,
        ];

        foreach ($definitions as $code => $attrs) {
            $corridors[$code] = RouteCorridor::updateOrCreate(['code' => $code], $attrs);
        }

        return $corridors;
    }

    private function scenarios(): array
    {
        return [
            ['ref' => 'PO-1001', 'mode' => 'sea', 'vehicle' => 'MV Euro-Asia Pioneer', 'voyage' => 'VOY-EA401', 'corridor' => 'SEA_EU_SUEZ', 'status' => 'DELIVERED', 'cust' => 0, 'carrier' => 'EAS', 'from' => 'IDBLW', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => 45, 'days' => 24, 'shift' => -2, 'cargo' => 'Palm oil derivatives', 'qty' => 40, 'weight' => 18000, 'volume' => 42],
            ['ref' => 'PO-1002', 'mode' => 'sea', 'vehicle' => 'MV Southern Horizon', 'voyage' => 'VOY-SC212', 'corridor' => 'SEA_AU_SUNDA', 'status' => 'DELIVERED', 'cust' => 1, 'carrier' => 'SCL', 'from' => 'IDTPP', 'to' => 'AUSYD', 'via' => [], 'ago' => 30, 'days' => 12, 'shift' => 30, 'cargo' => 'Furniture', 'qty' => 120, 'weight' => 9500, 'volume' => 60],
            ['ref' => 'PO-1003', 'mode' => 'land', 'vehicle' => 'Aceh Express TRK-14', 'voyage' => 'TRP-884', 'corridor' => 'LAND_SUMATRA_A1', 'status' => 'DELIVERED', 'cust' => 2, 'carrier' => 'ACE', 'from' => 'IDBLW', 'to' => 'IDKRG', 'via' => [], 'ago' => 20, 'days' => 2, 'shift' => 4, 'cargo' => 'Coffee beans', 'qty' => 300, 'weight' => 21000, 'volume' => 38],
            ['ref' => 'PO-1004', 'mode' => 'sea', 'vehicle' => 'MV Euro-Asia Merlion', 'voyage' => 'VOY-EA418', 'corridor' => 'SEA_EU_SUEZ', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'EAS', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 'ago' => 10, 'days' => 30, 'shift' => 0, 'cargo' => 'Rubber sheets', 'qty' => 80, 'weight' => 24000, 'volume' => 55],
            ['ref' => 'PO-1005', 'mode' => 'sea', 'vehicle' => 'MV Nusantara Jaya', 'voyage' => 'VOY-NL709', 'corridor' => 'SEA_EU_SUEZ', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'NOL', 'from' => 'IDBLW', 'to' => 'NLRTM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => 14, 'days' => 24, 'shift' => 36, 'cargo' => 'Spices', 'qty' => 200, 'weight' => 12000, 'volume' => 30, 'exception' => ['WEATHER_DELAY', 'HIGH', 'OPEN', 30]],
            ['ref' => 'PO-1006', 'mode' => 'air', 'vehicle' => 'PFC Freighter B77F', 'voyage' => 'PF-612', 'corridor' => 'AIR_EU_NORTH', 'status' => 'IN_TRANSIT', 'cust' => 1, 'carrier' => 'PFC', 'from' => 'CGK_AIR', 'to' => 'FRA_AIR', 'via' => ['DXB_AIR'], 'ago' => 2, 'days' => 3, 'shift' => 14, 'cargo' => 'Textiles & samples', 'qty' => 500, 'weight' => 4200, 'volume' => 24, 'exception' => ['PORT_CONGESTION', 'MEDIUM', 'INVESTIGATING', 12]],
            ['ref' => 'PO-1007', 'mode' => 'sea', 'vehicle' => 'MV Aceh Samudra', 'voyage' => 'VOY-AC305', 'corridor' => 'SEA_AU_SUNDA', 'status' => 'IN_TRANSIT', 'cust' => 2, 'carrier' => 'ACE', 'from' => 'IDKRG', 'to' => 'AUSYD', 'via' => ['SGSIN'], 'ago' => 6, 'days' => 14, 'shift' => 5, 'cargo' => 'Seafood (frozen)', 'qty' => 90, 'weight' => 15000, 'volume' => 36, 'exception' => ['CUSTOMS_HOLD', 'LOW', 'RESOLVED', 40]],
            ['ref' => 'PO-1008', 'mode' => 'air', 'vehicle' => 'NOL Cargo B767F', 'voyage' => 'NL-204', 'corridor' => 'AIR_EU_GULF', 'status' => 'PICKED_UP', 'cust' => 1, 'carrier' => 'NOL', 'from' => 'CGK_AIR', 'to' => 'AMS_AIR', 'via' => [], 'ago' => 1, 'days' => 2, 'shift' => 0, 'cargo' => 'Electronics parts', 'qty' => 60, 'weight' => 1850, 'volume' => 9],
            ['ref' => 'PO-1009', 'mode' => 'multimodal', 'vehicle' => 'MV Euro-Asia Express / Rail', 'voyage' => 'MM-501', 'corridor' => 'MULTI_EU_HUB', 'status' => 'BOOKED', 'cust' => 2, 'carrier' => 'EAS', 'from' => 'IDTPP', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => -3, 'days' => 26, 'shift' => 0, 'cargo' => 'Handicrafts', 'qty' => 150, 'weight' => 5000, 'volume' => 25],
            ['ref' => 'PO-1010', 'mode' => 'land', 'vehicle' => 'Aceh Express TRK-22', 'voyage' => 'TRP-910', 'corridor' => 'LAND_SUMATRA_A1', 'status' => 'CREATED', 'cust' => 0, 'carrier' => 'ACE', 'from' => 'IDKRG', 'to' => 'IDBLW', 'via' => [], 'ago' => -6, 'days' => 2, 'shift' => 0, 'cargo' => 'Fertilizer', 'qty' => 100, 'weight' => 20000, 'volume' => 30],
            ['ref' => 'PO-1011', 'mode' => 'sea', 'vehicle' => 'MV Pacific Trader', 'voyage' => 'VOY-PF118', 'corridor' => 'SEA_EU_SUEZ', 'status' => 'CANCELLED', 'cust' => 1, 'carrier' => 'PFC', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD'], 'ago' => -10, 'days' => 30, 'shift' => 0, 'cargo' => 'Wood panels', 'qty' => 70, 'weight' => 14000, 'volume' => 44],
            ['ref' => 'PO-1012', 'mode' => 'sea', 'vehicle' => 'MV Southern Star', 'voyage' => 'VOY-SC229', 'corridor' => 'SEA_AU_SUNDA', 'status' => 'IN_TRANSIT', 'cust' => 2, 'carrier' => 'SCL', 'from' => 'IDTPP', 'to' => 'AUSYD', 'via' => [], 'ago' => 5, 'days' => 12, 'shift' => 8, 'cargo' => 'Ceramic tiles', 'qty' => 400, 'weight' => 22000, 'volume' => 40, 'exception' => ['DAMAGED', 'MEDIUM', 'OPEN', 18]],
            ['ref' => 'PO-1013', 'mode' => 'sea', 'vehicle' => 'MV Nusantara Baruna', 'voyage' => 'VOY-NL724', 'corridor' => 'SEA_EU_SUEZ', 'status' => 'IN_TRANSIT', 'cust' => 0, 'carrier' => 'NOL', 'from' => 'IDBLW', 'to' => 'DEHAM', 'via' => ['SGSIN', 'LKCMB', 'EGPSD', 'NLRTM'], 'ago' => 18, 'days' => 28, 'shift' => 40, 'cargo' => 'Cocoa powder', 'qty' => 110, 'weight' => 17000, 'volume' => 35, 'exception' => ['DOCUMENTATION_ISSUE', 'HIGH', 'OPEN', 50]],
        ];
    }

    private function seedShipment(int $number, array $s, User $operator, array $customers, array $carriers, array $locations, array $corridors): void
    {
        $now = now();
        $status = ShipmentStatus::from($s['status']);
        $mode = TransportMode::from($s['mode']);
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
            'transport_mode' => $mode,
            'vehicle_name' => $s['vehicle'],
            'voyage_number' => $s['voyage'],
            'corridor_id' => $corridors[$s['corridor']]->id,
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
                $unit = $mode->vehicleLabel();
                $add($pickup->copy()->addHours(6), ShipmentStatus::InTransit, 'STATUS_CHANGE', $origin, "{$unit} departed {$origin->name}.");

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
                        "{$unit} position update."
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
