<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_operator_opens_exception_and_timeline_marks_it(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Missing documents',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'OPEN')
            ->assertJsonPath('data.type', 'CUSTOMS_HOLD');

        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'is_exception' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.opened']);
    }

    public function test_exception_input_is_validated(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'NOT_REAL', 'severity' => 'HIGH'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_exception_lifecycle_sets_resolved_time(): void
    {
        $shipment = $this->makeShipment();
        $operator = $this->makeUser(Role::Operator);
        Sanctum::actingAs($operator);

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'DAMAGED', 'severity' => 'MEDIUM',
        ])->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])
            ->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])
            ->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        $this->assertNotNull(\App\Models\ShipmentException::find($id)->resolved_at);

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_exception_cannot_go_back_from_investigating_to_open(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'MISROUTED', 'severity' => 'LOW',
        ])->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertOk();
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])
            ->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_customer_can_read_but_not_manage_exceptions(): void
    {
        $customer = $this->makeUser();
        $shipment = $this->makeShipment($customer);

        Sanctum::actingAs($this->makeUser(Role::Operator));
        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'WEATHER_DELAY', 'severity' => 'LOW',
        ])->json('data.id');

        Sanctum::actingAs($customer);
        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'DAMAGED', 'severity' => 'LOW',
        ])->assertStatus(403);
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertStatus(403);
    }

    public function test_customer_cannot_read_exceptions_of_other_customers(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser());

        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertStatus(403);
    }
}
