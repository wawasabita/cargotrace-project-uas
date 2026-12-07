<?php

namespace Tests\Feature;

use App\Enums\CorridorStatus;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\TransportMode;
use App\Models\RouteCorridor;
use App\Services\EtaService;
use App\Services\RouteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class CorridorAndRouteTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    private function createCorridorPair(): array
    {
        $detour = RouteCorridor::create([
            'code' => 'AIR_SOUTH',
            'name' => 'Southern Airway',
            'transport_mode' => TransportMode::Air,
            'status' => CorridorStatus::Active,
            'waypoints' => [
                ['lat' => 12.5, 'lng' => 84.0, 'label' => 'Bengal'],
                ['lat' => 24.9, 'lng' => 55.2, 'label' => 'Dubai'],
            ],
            'extra_hours' => 6,
        ]);

        $primary = RouteCorridor::create([
            'code' => 'AIR_NORTH',
            'name' => 'Northern FIR Airway',
            'transport_mode' => TransportMode::Air,
            'status' => CorridorStatus::Blocked,
            'advisory' => 'Airspace closed by NOTAM.',
            'detour_corridor_id' => $detour->id,
            'waypoints' => [
                ['lat' => 25.0, 'lng' => 102.7, 'label' => 'Kunming'],
                ['lat' => 43.2, 'lng' => 76.9, 'label' => 'Almaty'],
            ],
            'extra_hours' => 6,
        ]);

        return [$primary, $detour];
    }

    public function test_blocked_corridor_resolves_detour_and_shared_lanes_without_tenant_leak(): void
    {
        [$blocked, $detour] = $this->createCorridorPair();

        $custA = $this->makeUser(Role::Customer);
        $custB = $this->makeUser(Role::Customer);
        $origin = $this->makeLocation(['name' => 'Jakarta CGK', 'code' => 'CGK_T', 'latitude' => -6.12, 'longitude' => 106.65]);
        $dest = $this->makeLocation(['name' => 'Frankfurt FRA', 'code' => 'FRA_T', 'latitude' => 50.03, 'longitude' => 8.56]);

        $s1 = $this->makeShipment($custA, [
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'transport_mode' => TransportMode::Air,
            'vehicle_name' => 'Freighter 77F',
            'voyage_number' => 'CT-801',
            'corridor_id' => $blocked->id,
        ]);

        $s2 = $this->makeShipment($custB, [
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'transport_mode' => TransportMode::Air,
            'vehicle_name' => 'Cargo B767F',
            'voyage_number' => 'CT-802',
            'corridor_id' => $detour->id,
        ]);

        $routes = app(RouteService::class);
        $resolved = $routes->resolveShipmentRoute($s1);

        $this->assertTrue($resolved['is_detoured']);
        $this->assertSame('AIR_SOUTH', $resolved['active_corridor']['code']);
        $this->assertNotEmpty($resolved['blocked_coordinates']);
        $this->assertStringContainsString('Northern FIR Airway blocked', $resolved['corridor_advisory']);

        // Staff sees both shipments sharing the active detour corridor; Customer A only sees their own.
        $operator = $this->makeUser(Role::Operator);
        $this->assertCount(1, $routes->sharedShipments($s1, $operator));
        $this->assertCount(0, $routes->sharedShipments($s1, $custA));

        $global = $routes->globalMapData($operator);
        $this->assertCount(2, $global['shipments']);
        $this->assertSame(2, $global['shipments'][0]['lane_count']);
        $this->assertNotSame(
            $global['shipments'][0]['coordinates'][1],
            $global['shipments'][1]['coordinates'][1]
        );
        // Endpoints stay exact on origin/destination.
        $this->assertSame($global['shipments'][0]['coordinates'][0], $global['shipments'][1]['coordinates'][0]);
    }

    public function test_api_shipment_creation_supports_transport_mode_and_corridor(): void
    {
        [$blocked, $detour] = $this->createCorridorPair();
        $operator = $this->makeUser(Role::Operator);
        $customer = $this->makeUser(Role::Customer);
        $carrier = $this->makeCarrier();
        $origin = $this->makeLocation();
        $dest = $this->makeLocation();

        Sanctum::actingAs($operator);

        $response = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'transport_mode' => 'air',
            'vehicle_name' => 'Cargo B77F',
            'voyage_number' => 'SQ-710',
            'corridor_id' => $blocked->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Medical Cold Chain',
            'weight_kg' => 1250,
            'volume_cbm' => 8.5,
            'expected_departure_at' => now()->addHours(2)->toDateTimeString(),
            'expected_arrival_at' => now()->addDays(2)->toDateTimeString(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.transport_mode', 'air')
            ->assertJsonPath('data.vehicle_name', 'Cargo B77F')
            ->assertJsonPath('data.voyage_number', 'SQ-710')
            ->assertJsonPath('data.corridor.code', 'AIR_NORTH');

        $shipmentId = $response->json('data.id');
        $this->getJson("/api/shipments/{$shipmentId}")
            ->assertOk()
            ->assertJsonPath('meta.route.is_detoured', true)
            ->assertJsonPath('meta.route.active_corridor.id', $detour->id);
    }

    public function test_corridor_web_and_api_rbac(): void
    {
        [$primary, $detour] = $this->createCorridorPair();
        $operator = $this->makeUser(Role::Operator);
        $customer = $this->makeUser(Role::Customer);

        $this->actingAs($customer)->get('/corridors')->assertForbidden();
        $this->actingAs($operator)->get('/corridors')->assertOk()->assertSee('AIR_NORTH');

        $this->actingAs($operator)->patch("/corridors/{$primary->id}", [
            'status' => 'ACTIVE',
            'detour_corridor_id' => $detour->id,
            'extra_hours' => 0,
            'advisory' => '',
        ])->assertRedirect('/corridors');

        $this->assertSame(CorridorStatus::Active, $primary->fresh()->status);

        Sanctum::actingAs($customer);
        $this->getJson('/api/corridors')->assertForbidden();

        Sanctum::actingAs($operator);
        $this->getJson('/api/corridors')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_admin_can_update_delay_thresholds(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $operator = $this->makeUser(Role::Operator);

        $this->actingAs($operator)->get('/settings')->assertForbidden();
        $this->actingAs($admin)->get('/settings')->assertOk()->assertSee('Delay Rules');

        $this->actingAs($admin)->patch('/settings', [
            'delay_low_max_hours' => 10,
            'delay_threshold_hours' => 30,
        ])->assertRedirect('/settings');

        $eta = app(EtaService::class);
        $this->assertSame(Severity::Low, $eta->severityFor(10));
        $this->assertSame(Severity::Medium, $eta->severityFor(30));
        $this->assertSame(Severity::High, $eta->severityFor(31));
    }

    public function test_web_locale_can_switch_to_indonesian_and_back(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Total shipments');

        $this->actingAs($admin)->post('/locale', ['locale' => 'id'])->assertRedirect();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Total pengiriman');

        $this->actingAs($admin)->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Total shipments');
    }
}
