<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function alert(User $user, Shipment $shipment, string $message, string $type = 'delay'): string
    {
        $user->notify(new ShipmentAlert($shipment, $type, $message));

        return $user->notifications()->latest()->first()->id;
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
        $this->patch('/notifications/anything/read')->assertRedirect('/login');
        $this->post('/notifications/read-all')->assertRedirect('/login');
    }

    public function test_users_only_see_their_own_notifications(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $bob = $this->userWithRole(UserRole::Customer);
        $this->alert($alice, $this->shipmentFor($alice, ShipmentStatus::InTransit), 'Alice delay message');
        $this->alert($bob, $this->shipmentFor($bob, ShipmentStatus::InTransit), 'Bob private message');

        $this->actingAs($alice)->get('/notifications')
            ->assertOk()
            ->assertSee('Alice delay message')
            ->assertDontSee('Bob private message');
    }

    public function test_the_page_has_an_empty_state(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Customer))->get('/notifications')
            ->assertOk()->assertSee('No notifications yet');
    }

    public function test_the_navigation_shows_the_unread_count(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($alice, ShipmentStatus::InTransit);
        $this->alert($alice, $shipment, 'One');
        $this->alert($alice, $shipment, 'Two', 'exception');

        $this->actingAs($alice)->get('/shipments')
            ->assertOk()
            ->assertSee('aria-label="2 unread notifications"', false);
    }

    public function test_opening_a_notification_marks_it_as_read_and_goes_to_the_shipment(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($alice, ShipmentStatus::InTransit);
        $id = $this->alert($alice, $shipment, 'Delayed');

        $this->actingAs($alice)->patch("/notifications/{$id}/read")
            ->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(0, $alice->unreadNotifications()->count());
    }

    public function test_marking_as_read_can_stay_on_the_page(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $id = $this->alert($alice, $this->shipmentFor($alice, ShipmentStatus::InTransit), 'Delayed');

        $this->actingAs($alice)->from('/notifications')->patch("/notifications/{$id}/read", ['stay' => 1])
            ->assertRedirect('/notifications');

        $this->assertSame(0, $alice->unreadNotifications()->count());
    }

    public function test_nobody_can_read_someone_elses_notification(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $bob = $this->userWithRole(UserRole::Customer);
        $id = $this->alert($bob, $this->shipmentFor($bob, ShipmentStatus::InTransit), 'Bob only');

        $this->actingAs($alice)->patch("/notifications/{$id}/read")->assertNotFound();

        $this->assertSame(1, $bob->unreadNotifications()->count());
    }

    public function test_everything_can_be_marked_as_read_at_once(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($alice, ShipmentStatus::InTransit);
        $this->alert($alice, $shipment, 'One');
        $this->alert($alice, $shipment, 'Two');

        $this->actingAs($alice)->post('/notifications/read-all')->assertSessionHas('status');

        $this->assertSame(0, $alice->unreadNotifications()->count());
    }

    public function test_there_is_no_open_button_for_a_deleted_shipment(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($alice); // CREATED, so it can be deleted
        $this->alert($alice, $shipment, 'Gone soon');
        $shipment->delete();

        $this->actingAs($alice)->get('/notifications')
            ->assertOk()->assertSee('Gone soon')->assertDontSee('Open shipment');
    }

    public function test_a_notification_never_opens_a_shipment_the_user_may_not_see(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $bobsShipment = $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit);
        $id = $this->alert($alice, $bobsShipment, 'Odd one');

        $this->actingAs($alice)->get('/notifications')->assertOk()->assertDontSee('Open shipment');

        $this->actingAs($alice)->from('/notifications')->patch("/notifications/{$id}/read")
            ->assertRedirect('/notifications');
    }

    public function test_staff_get_a_notification_when_an_exception_is_reported(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $operator = $this->userWithRole(UserRole::Operator);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);

        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'HIGH', 'description' => 'Crushed pallet.'])
            ->assertSessionHasNoErrors();

        $this->actingAs($customer)->get('/notifications')
            ->assertOk()->assertSee('Exception')->assertSee($shipment->shipment_number);
    }
}
