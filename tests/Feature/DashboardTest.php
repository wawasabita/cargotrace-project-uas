<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_metrics_come_from_the_database(): void
    {
        $customer = $this->makeUser();
        $this->makeShipment($customer, ['status' => 'IN_TRANSIT', 'is_delayed' => true, 'delay_hours' => 10]);
        $this->makeShipment($customer, ['status' => 'DELIVERED']);
        $this->makeShipment($customer, ['status' => 'DELIVERED', 'is_delayed' => true, 'delay_hours' => 2]);
        $this->makeShipment($this->makeUser(), ['status' => 'CREATED']);

        $shipment = $this->makeShipment();
        $shipment->exceptions()->create([
            'type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'detected_at' => now(),
        ]);

        Sanctum::actingAs($this->makeUser(Role::Admin));

        $response = $this->getJson('/api/dashboard')->assertOk();

        $this->assertSame(5, $response->json('data.totals.shipments'));
        $this->assertSame(1, $response->json('data.totals.in_transit'));
        $this->assertSame(2, $response->json('data.totals.delivered'));
        $this->assertSame(2, $response->json('data.totals.delayed'));
        $this->assertSame(1, $response->json('data.totals.open_exceptions'));
        $this->assertEquals(50.0, $response->json('data.rates.on_time_delivery_rate_percent'));
        $this->assertEquals(6.0, $response->json('data.averages.delay_hours'));
    }

    public function test_customer_dashboard_is_scoped_to_own_shipments(): void
    {
        $customer = $this->makeUser();
        $this->makeShipment($customer);
        $this->makeShipment();
        $this->makeShipment();

        Sanctum::actingAs($customer);

        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.totals.shipments', 1);
    }

    public function test_empty_database_does_not_break_the_dashboard(): void
    {
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.totals.shipments', 0)
            ->assertJsonPath('data.averages.delay_hours', null);
    }
}
