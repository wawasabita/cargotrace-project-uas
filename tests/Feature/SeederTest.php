<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_consistent_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(13, Shipment::count());
        $this->assertSame(6, User::count());
        $this->assertGreaterThan(0, ShipmentException::count());
        $this->assertGreaterThan(0, Shipment::where('is_delayed', true)->count());
        $this->assertGreaterThan(0, Shipment::where('status', 'DELIVERED')->count());

        $this->assertSame(0, Shipment::where('status', 'DELIVERED')->whereNull('actual_arrival_at')->count());
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(13, Shipment::count());
        $this->assertSame(6, User::count());
    }
}
