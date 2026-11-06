<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    private function event(array $overrides = []): array
    {
        return array_merge([
            'occurred_at' => now()->subHour()->toDateTimeString(),
            'location_id' => $this->makeLocation()->id,
            'description' => 'Test event',
        ], $overrides);
    }

    public function test_valid_status_progression(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $steps = [
            ['BOOKED', now()->subHours(5)],
            ['PICKED_UP', now()->subHours(4)],
            ['IN_TRANSIT', now()->subHours(3)],
            ['DELIVERED', now()->subHours(2)],
        ];

        foreach ($steps as [$status, $time]) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
                'status' => $status,
                'occurred_at' => $time->toDateTimeString(),
            ]))->assertStatus(201)->assertJsonPath('data.status', $status);
        }

        $shipment->refresh();
        $this->assertSame('DELIVERED', $shipment->status->value);
        $this->assertNotNull($shipment->actual_arrival_at);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event(['status' => 'DELIVERED']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertSame('CREATED', $shipment->fresh()->status->value);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_delivered_shipment_cannot_go_back(): void
    {
        $shipment = $this->makeShipment(null, ['status' => 'DELIVERED']);
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event(['status' => 'CREATED']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event())
            ->assertStatus(422);
    }

    public function test_event_cannot_be_older_than_latest_event(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
            'occurred_at' => now()->subHour()->toDateTimeString(),
        ]))->assertStatus(201);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
            'occurred_at' => now()->subHours(3)->toDateTimeString(),
        ]))->assertStatus(422)->assertJsonValidationErrors(['occurred_at']);
    }

    public function test_event_cannot_be_in_the_future(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
            'occurred_at' => now()->addDays(2)->toDateTimeString(),
        ]))->assertStatus(422)->assertJsonValidationErrors(['occurred_at']);
    }

    public function test_history_is_preserved_when_new_events_are_added(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
            'status' => 'BOOKED',
            'occurred_at' => now()->subHours(3)->toDateTimeString(),
            'description' => 'First',
        ]))->assertStatus(201);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event([
            'status' => 'PICKED_UP',
            'occurred_at' => now()->subHours(2)->toDateTimeString(),
            'description' => 'Second',
        ]))->assertStatus(201);

        $this->assertDatabaseCount('tracking_events', 2);
        $this->assertDatabaseHas('tracking_events', ['description' => 'First']);
    }

    public function test_tracking_events_cannot_be_modified_or_deleted(): void
    {
        $shipment = $this->makeShipment();
        $event = $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now()->subHour(),
            'latitude' => 1,
            'longitude' => 2,
            'description' => 'Original',
        ]);

        $event->description = 'Tampered';
        $event->save();
        $event->delete();

        $this->assertSame('Original', TrackingEvent::find($event->id)->description);
    }

    public function test_timeline_is_chronological_and_marks_exceptions(): void
    {
        $shipment = $this->makeShipment();

        foreach ([['Later', 2], ['Earliest', 5], ['Middle', 3]] as [$text, $hoursAgo]) {
            $shipment->trackingEvents()->create([
                'event_type' => 'CHECKPOINT',
                'occurred_at' => now()->subHours($hoursAgo),
                'latitude' => 1,
                'longitude' => 2,
                'description' => $text,
                'is_exception' => $text === 'Middle',
            ]);
        }

        Sanctum::actingAs($this->makeUser(Role::Admin));

        $response = $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk();

        $this->assertSame(['Earliest', 'Middle', 'Later'], collect($response->json('data'))->pluck('description')->all());
        $this->assertTrue($response->json('data.1.is_exception'));
    }

    public function test_current_location_uses_latest_valid_event(): void
    {
        $shipment = $this->makeShipment();

        $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHours(5),
            'latitude' => 1.0, 'longitude' => 2.0,
        ]);
        $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHours(3),
            'latitude' => 3.0, 'longitude' => 4.0,
        ]);
        $shipment->trackingEvents()->create([
            'event_type' => 'EXCEPTION', 'occurred_at' => now()->subHour(),
            'latitude' => 9.0, 'longitude' => 9.0, 'is_exception' => true,
        ]);

        $this->assertSame(3.0, $shipment->currentLocation()['latitude']);
    }

    public function test_customer_cannot_add_tracking_events(): void
    {
        $customer = $this->makeUser();
        $shipment = $this->makeShipment($customer);
        Sanctum::actingAs($customer);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event())->assertStatus(403);
        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk();
    }

    public function test_tracking_requires_a_location_or_coordinates(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'occurred_at' => now()->subHour()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['location_id']);
    }
}
