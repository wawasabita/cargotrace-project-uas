<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class ExternalApiTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_geocode_returns_places(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['display_name' => 'Port of Rotterdam, Netherlands', 'lat' => '51.95', 'lon' => '4.14'],
            ], 200),
        ]);
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->getJson('/api/geocode?q=Rotterdam')
            ->assertOk()
            ->assertJsonPath('data.0.latitude', 51.95)
            ->assertJsonPath('data.0.longitude', 4.14);

        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent'));
    }

    public function test_geocode_handles_empty_results(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([], 200)]);
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson('/api/geocode?q=Nowhere')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('message', 'No results found.');
    }

    public function test_geocode_handles_server_error(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('boom', 500)]);
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson('/api/geocode?q=Rotterdam')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_geocode_handles_timeout(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));
        Sanctum::actingAs($this->makeUser(Role::Admin));

        $this->getJson('/api/geocode?q=Rotterdam')->assertStatus(503);
    }

    public function test_geocode_is_not_available_to_customers(): void
    {
        Http::fake();
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/geocode?q=Rotterdam')->assertStatus(403);
        Http::assertNothingSent();
    }

    public function test_weather_for_current_location(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-11-01T10:00',
                    'temperature_2m' => 28.4,
                    'wind_speed_10m' => 12.1,
                    'precipitation' => 0.2,
                    'weather_code' => 61,
                ],
            ], 200),
        ]);

        $shipment = $this->makeShipment();
        $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHour(), 'latitude' => 1.3, 'longitude' => 103.8,
        ]);
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->getJson("/api/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonPath('data.condition', 'Rain')
            ->assertJsonPath('data.temperature_c', 28.4);
    }

    public function test_weather_failure_is_handled(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('down', 503)]);

        $shipment = $this->makeShipment();
        $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT', 'occurred_at' => now()->subHour(), 'latitude' => 1.3, 'longitude' => 103.8,
        ]);
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->getJson("/api/shipments/{$shipment->id}/weather")
            ->assertStatus(503)
            ->assertJsonPath('data', null);
    }

    public function test_weather_without_known_location_returns_empty_data(): void
    {
        Http::fake();
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser(Role::Operator));

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertOk()->assertJsonPath('data', null);
        Http::assertNothingSent();
    }

    public function test_customer_cannot_read_weather_of_foreign_shipment(): void
    {
        Http::fake();
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->makeUser());

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertStatus(403);
    }
}
