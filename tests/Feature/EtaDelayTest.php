<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Severity;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class EtaDelayTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_severity_bands_with_default_threshold(): void
    {
        $eta = app(EtaService::class);

        $this->assertNull($eta->severityFor(0));
        $this->assertNull($eta->severityFor(-3));
        $this->assertSame(Severity::Low, $eta->severityFor(3));
        $this->assertSame(Severity::Low, $eta->severityFor(6));
        $this->assertSame(Severity::Medium, $eta->severityFor(6.01));
        $this->assertSame(Severity::Medium, $eta->severityFor(24));
        $this->assertSame(Severity::High, $eta->severityFor(24.01));
    }

    public function test_threshold_follows_group_configuration(): void
    {
        config(['cargotrace.delay.threshold_hours' => 12]);

        $eta = app(EtaService::class);

        $this->assertSame(Severity::Medium, $eta->severityFor(12));
        $this->assertSame(Severity::High, $eta->severityFor(13));
    }

    public function test_shipment_is_marked_delayed_when_eta_is_after_expected_arrival(): void
    {
        $expected = now()->addDays(5)->startOfMinute();
        $shipment = $this->makeShipment(null, [
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(30),
        ]);

        $result = app(EtaService::class)->evaluate($shipment);

        $shipment->refresh();
        $this->assertTrue($result['is_delayed']);
        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(30.0, $shipment->delay_hours);
        $this->assertSame(Severity::High, $shipment->delay_severity);
        $this->assertStringContainsString('30.00', $result['reason']);
        $this->assertDatabaseHas('notifications', ['shipment_id' => $shipment->id, 'title' => 'Delay detected']);
    }

    public function test_shipment_on_time_is_not_delayed(): void
    {
        $expected = now()->addDays(5);
        $shipment = $this->makeShipment(null, [
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->subHours(2),
            'is_delayed' => true,
            'delay_hours' => 5,
        ]);

        $result = app(EtaService::class)->evaluate($shipment);

        $this->assertFalse($result['is_delayed']);
        $this->assertFalse($shipment->fresh()->is_delayed);
        $this->assertSame(0.0, $shipment->fresh()->delay_hours);
    }

    public function test_delivered_shipment_compares_actual_arrival(): void
    {
        $expected = now()->subDays(1)->startOfMinute();
        $shipment = $this->makeShipment(null, [
            'status' => 'DELIVERED',
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected,
            'actual_arrival_at' => $expected->copy()->addHours(4),
        ]);

        $result = app(EtaService::class)->calculate($shipment);

        $this->assertTrue($result['is_delayed']);
        $this->assertSame('LOW', $result['severity']);
        $this->assertSame('actual_arrival_at', $result['values']['compared_with']);
    }

    public function test_tracking_event_with_new_eta_triggers_delay(): void
    {
        $expected = now()->addDays(3)->startOfMinute();
        $shipment = $this->makeShipment(null, [
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected,
        ]);
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'occurred_at' => now()->subHour()->toDateTimeString(),
            'location_id' => $this->makeLocation()->id,
            'estimated_arrival_at' => $expected->copy()->addHours(10)->toDateTimeString(),
        ])->assertStatus(201);

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(Severity::Medium, $shipment->delay_severity);
    }

    public function test_changing_expected_arrival_recalculates_delay(): void
    {
        $expected = now()->addDays(3)->startOfMinute();
        $shipment = $this->makeShipment(null, [
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(30),
            'is_delayed' => true,
            'delay_hours' => 30,
            'delay_severity' => 'HIGH',
        ]);
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'expected_arrival_at' => $expected->copy()->addHours(40)->toDateTimeString(),
        ])->assertOk()->assertJsonPath('data.delay.is_delayed', false);
    }
}
