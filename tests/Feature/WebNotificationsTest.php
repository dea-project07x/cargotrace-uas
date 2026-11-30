<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Notifications\ShipmentAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class WebNotificationsTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_cannot_view_notifications(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
    }

    public function test_users_see_only_their_own_notifications_and_can_mark_them_read(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $bob = $this->userWithRole(UserRole::Customer);

        $aliceShipment = $this->shipmentFor($alice);
        $bobShipment = $this->shipmentFor($bob);

        $alice->notify(new ShipmentAlert($aliceShipment, 'delay', 'Alice shipment delayed.'));
        $bob->notify(new ShipmentAlert($bobShipment, 'exception', 'Bob shipment held.'));

        $this->actingAs($alice)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('Alice shipment delayed.')
            ->assertDontSee('Bob shipment held.');

        $aliceNotification = $alice->notifications()->firstOrFail();
        $bobNotification = $bob->notifications()->firstOrFail();

        // Alice cannot mark Bob's notification as read.
        $this->actingAs($alice)
            ->patch("/notifications/{$bobNotification->id}/read")
            ->assertNotFound();

        $this->actingAs($alice)
            ->patch("/notifications/{$aliceNotification->id}/read?open=1")
            ->assertRedirect(route('shipments.show', $aliceShipment));

        $this->assertNotNull($aliceNotification->fresh()->read_at);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $operator = $this->userWithRole(UserRole::Operator);
        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer));

        $operator->notify(new ShipmentAlert($shipment, 'delay', 'First alert.'));
        $operator->notify(new ShipmentAlert($shipment, 'exception', 'Second alert.'));

        $this->assertSame(2, $operator->unreadNotifications()->count());

        $this->actingAs($operator)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $operator->fresh()->unreadNotifications()->count());
    }
}
