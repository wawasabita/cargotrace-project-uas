<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_operator_can_create_shipment(): void
    {
        $customer = $this->makeUser();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $response = $this->postJson('/api/shipments', $this->shipmentPayload($customer))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'CREATED');

        $this->assertStringStartsWith('CT-', $response->json('data.shipment_number'));
        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseCount('shipment_items', 1);
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created']);
    }

    public function test_client_cannot_set_status_when_creating(): void
    {
        $customer = $this->makeUser();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson('/api/shipments', $this->shipmentPayload($customer, ['status' => 'DELIVERED']))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'CREATED');
    }

    public function test_validation_errors_return_422(): void
    {
        $customer = $this->makeUser();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson('/api/shipments', $this->shipmentPayload($customer, [
            'expected_arrival_at' => now()->subDay()->toDateTimeString(),
            'weight_kg' => -5,
        ]))->assertStatus(422)->assertJsonValidationErrors(['expected_arrival_at', 'weight_kg']);
    }

    public function test_origin_and_destination_must_differ(): void
    {
        $customer = $this->makeUser();
        $location = $this->makeLocation();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson('/api/shipments', $this->shipmentPayload($customer, [
            'origin_id' => $location->id,
            'destination_id' => $location->id,
        ]))->assertStatus(422)->assertJsonValidationErrors(['destination_id']);
    }

    public function test_customer_cannot_create_shipment(): void
    {
        $customer = $this->makeUser();
        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', $this->shipmentPayload($customer))->assertStatus(403);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $mine = $this->makeUser();
        $other = $this->makeUser();
        $ownShipment = $this->makeShipment($mine);
        $foreign = $this->makeShipment($other);

        Sanctum::actingAs($mine);

        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownShipment->id);

        $this->getJson("/api/shipments/{$ownShipment->id}")->assertOk();
        $this->getJson("/api/shipments/{$foreign->id}")->assertStatus(403);
        $this->getJson("/api/shipments/{$foreign->id}/tracking")->assertStatus(403);
    }

    public function test_staff_sees_all_shipments_with_pagination(): void
    {
        $this->makeShipment();
        $this->makeShipment();
        $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->getJson('/api/shipments?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_search_and_filters(): void
    {
        $this->makeShipment(null, ['shipment_number' => 'CT-ALPHA-1', 'status' => 'IN_TRANSIT']);
        $this->makeShipment(null, ['shipment_number' => 'CT-BETA-2', 'is_delayed' => true]);
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson('/api/shipments?q=ALPHA')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?status=IN_TRANSIT')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?delayed=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shipment_number', 'CT-BETA-2');
        $this->getJson('/api/shipments?status=NOT_A_STATUS')->assertStatus(422);
    }

    public function test_update_cannot_change_status(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'cargo_type' => 'Machinery',
            'status' => 'DELIVERED',
        ])->assertOk()->assertJsonPath('data.cargo_type', 'Machinery')->assertJsonPath('data.status', 'CREATED');
    }

    public function test_operator_cannot_update_terminal_shipment(): void
    {
        $shipment = $this->makeShipment(null, ['status' => 'DELIVERED']);
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'Changed'])->assertStatus(403);
    }

    public function test_only_admin_can_delete(): void
    {
        $shipment = $this->makeShipment();

        Sanctum::actingAs($this->makeUser(Role::Operator));
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        Sanctum::actingAs($this->makeUser(Role::Admin));
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(204);

        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);
        $this->getJson("/api/shipments/{$shipment->id}")->assertStatus(404);
    }

    public function test_show_includes_current_location_and_eta(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson("/api/shipments/{$shipment->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['shipment_number', 'delay'], 'meta' => ['current_location', 'eta' => ['is_delayed', 'reason']]]);
    }

    public function test_carriers_and_locations_are_admin_managed(): void
    {
        Sanctum::actingAs($this->makeUser(Role::Operator));
        $this->getJson('/api/carriers')->assertOk();
        $this->postJson('/api/carriers', ['name' => 'X Lines', 'code' => 'XL'])->assertStatus(403);

        Sanctum::actingAs($this->makeUser(Role::Admin));
        $this->postJson('/api/carriers', ['name' => 'X Lines', 'code' => 'XL'])->assertStatus(201);
        $this->postJson('/api/carriers', ['name' => 'X Lines', 'code' => 'XL2'])->assertStatus(422);
        $this->postJson('/api/locations', [
            'name' => 'Test Port', 'code' => 'TP1', 'type' => 'port', 'city' => 'A', 'country' => 'B',
            'latitude' => 10, 'longitude' => 20,
        ])->assertStatus(201);

        Sanctum::actingAs($this->makeUser(Role::Customer));
        $this->getJson('/api/carriers')->assertStatus(403);
        $this->getJson('/api/locations')->assertStatus(403);
    }
}
