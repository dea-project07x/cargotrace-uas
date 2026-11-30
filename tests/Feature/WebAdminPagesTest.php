<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class WebAdminPagesTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_admins_can_access_admin_pages(): void
    {
        $this->get('/admin/carriers')->assertRedirect('/login');
        $this->get('/admin/locations')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/audit-logs')->assertRedirect('/login');

        foreach ([UserRole::Customer, UserRole::Operator] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/admin/carriers')->assertForbidden();
            $this->actingAs($user)->post('/admin/carriers', ['name' => 'X', 'code' => 'X1'])->assertForbidden();
            $this->actingAs($user)->get('/admin/locations')->assertForbidden();
            $this->actingAs($user)->post('/admin/locations', ['name' => 'X', 'code' => 'XX', 'city' => 'C', 'country_code' => 'ID', 'latitude' => 0, 'longitude' => 0])->assertForbidden();
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->post('/admin/users', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'customer', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertForbidden();
            $this->actingAs($user)->get('/admin/audit-logs')->assertForbidden();
        }
    }

    public function test_admin_can_crud_carriers_and_cannot_delete_used_carrier(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->post('/admin/carriers', [
            'name' => 'Archipelago Lines',
            'code' => 'apl',
            'contact_email' => 'ops@apl.test',
            'is_active' => '1',
        ])->assertRedirect(route('admin.carriers.index'));

        $carrier = Carrier::where('code', 'APL')->firstOrFail();
        $this->assertTrue($carrier->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'carrier.created', 'entity_type' => 'Carrier', 'entity_id' => $carrier->id]);

        $this->actingAs($admin)->put("/admin/carriers/{$carrier->id}", [
            'name' => 'Archipelago Shipping',
            'code' => 'APL',
            'contact_email' => 'support@apl.test',
        ])->assertRedirect(route('admin.carriers.index'));

        $this->assertFalse($carrier->fresh()->is_active);
        $this->assertSame('Archipelago Shipping', $carrier->fresh()->name);

        $this->actingAs($admin)->delete("/admin/carriers/{$carrier->id}")
            ->assertRedirect(route('admin.carriers.index'));
        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);

        // Carrier linked to an existing shipment cannot be deleted.
        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer));
        $this->actingAs($admin)->delete("/admin/carriers/{$shipment->carrier_id}")
            ->assertSessionHasErrors('carrier');
        $this->assertDatabaseHas('carriers', ['id' => $shipment->carrier_id]);
    }

    public function test_admin_can_crud_locations_and_cannot_delete_used_location(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->post('/admin/locations', [
            'name' => 'Belawan Port',
            'code' => 'idblw',
            'city' => 'Medan',
            'country_code' => 'id',
            'latitude' => 3.7850,
            'longitude' => 98.6850,
        ])->assertRedirect(route('admin.locations.index'));

        $location = Location::where('code', 'IDBLW')->firstOrFail();
        $this->assertSame('ID', $location->country_code);

        $this->actingAs($admin)->put("/admin/locations/{$location->id}", [
            'name' => 'Port of Belawan',
            'code' => 'IDBLW',
            'city' => 'Medan',
            'country_code' => 'ID',
            'latitude' => 3.79,
            'longitude' => 98.69,
        ])->assertRedirect(route('admin.locations.index'));

        $this->assertSame('Port of Belawan', $location->fresh()->name);

        $this->actingAs($admin)->delete("/admin/locations/{$location->id}")
            ->assertRedirect(route('admin.locations.index'));
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);

        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer));
        $this->actingAs($admin)->delete("/admin/locations/{$shipment->origin_id}")
            ->assertSessionHasErrors('location');
        $this->assertDatabaseHas('locations', ['id' => $shipment->origin_id]);
    }

    public function test_admin_can_manage_users_with_self_protection(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Operator',
            'email' => 'newop@cargotrace.test',
            'role' => 'operator',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'newop@cargotrace.test')->firstOrFail();
        $this->assertSame(UserRole::Operator, $created->role);

        // Admin cannot demote or delete themselves.
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'customer',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")
            ->assertSessionHasErrors('user');

        $this->actingAs($admin)->delete("/admin/users/{$created->id}")
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_admin_can_view_and_filter_audit_logs(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $carrier = Carrier::factory()->create(['name' => 'Audit Line', 'code' => 'AUD']);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'carrier.created',
            'entity_type' => 'Carrier',
            'entity_id' => $carrier->id,
            'new_values' => ['name' => 'Audit Line'],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/audit-logs?action=carrier.created')
            ->assertOk()
            ->assertSee('carrier.created')
            ->assertSee('Audit Line');
    }
}
