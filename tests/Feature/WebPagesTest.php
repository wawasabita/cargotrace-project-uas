<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CargoTraceFixtures;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use CargoTraceFixtures, RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('CargoTrace');
    }

    public function test_each_role_can_open_the_dashboard(): void
    {
        foreach ([Role::Admin, Role::Operator, Role::Customer] as $role) {
            $this->actingAs($this->makeUser($role))->get('/dashboard')->assertOk()->assertSee('Dashboard');
        }
    }

    public function test_staff_pages_render(): void
    {
        $shipment = $this->makeShipment();
        $this->actingAs($this->makeUser(Role::Operator));

        $this->get('/shipments')->assertOk()->assertSee($shipment->shipment_number);
        $this->get('/shipments/create')->assertOk();
        $this->get("/shipments/{$shipment->id}")->assertOk()->assertSee('Tracking timeline');
        $this->get("/shipments/{$shipment->id}/edit")->assertOk();
        $this->get('/exceptions')->assertOk();
        $this->get('/carriers')->assertOk();
        $this->get('/locations')->assertOk();
        $this->get('/notifications')->assertOk();
    }

    public function test_web_shipment_creation_flow(): void
    {
        $customer = $this->makeUser();
        $this->actingAs($this->makeUser(Role::Operator));

        $this->post('/shipments', $this->shipmentPayload($customer))->assertRedirect();

        $this->assertDatabaseCount('shipments', 1);
    }

    public function test_customer_cannot_open_staff_pages(): void
    {
        $this->actingAs($this->makeUser());

        $this->get('/shipments/create')->assertForbidden();
        $this->get('/carriers')->assertForbidden();
        $this->get('/exceptions')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/audit-logs')->assertForbidden();
        $this->post('/shipments', [])->assertForbidden();
    }

    public function test_customer_sees_only_own_shipment_pages(): void
    {
        $customer = $this->makeUser();
        $own = $this->makeShipment($customer);
        $foreign = $this->makeShipment();
        $this->actingAs($customer);

        $this->get("/shipments/{$own->id}")->assertOk();
        $this->get("/shipments/{$foreign->id}")->assertForbidden();
        $this->get('/shipments')->assertOk()->assertSee($own->shipment_number)->assertDontSee($foreign->shipment_number);
    }

    public function test_operator_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->makeUser(Role::Operator));

        $this->get('/users')->assertForbidden();
        $this->get('/audit-logs')->assertForbidden();
    }

    public function test_admin_pages_render_and_role_can_be_changed(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $target = $this->makeUser(Role::Customer);
        $this->actingAs($admin);

        $this->get('/users')->assertOk();
        $this->get('/audit-logs')->assertOk();

        $this->patch("/users/{$target->id}", ['role' => 'operator'])->assertRedirect();
        $this->assertSame(Role::Operator, $target->fresh()->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.role_changed']);

        $this->patch("/users/{$admin->id}", ['role' => 'customer'])->assertSessionHasErrors('role');
    }

    public function test_notification_can_only_be_read_by_its_owner(): void
    {
        $owner = $this->makeUser();
        $notification = \App\Models\AppNotification::create([
            'user_id' => $owner->id, 'title' => 'Hi', 'message' => 'Test',
        ]);

        $this->actingAs($this->makeUser())->post("/notifications/{$notification->id}/read")->assertForbidden();
        $this->actingAs($owner)->post("/notifications/{$notification->id}/read")->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
