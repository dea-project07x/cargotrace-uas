<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return $this->userWithRole(UserRole::Admin);
    }

    // ------------------------------------------------------------------ access

    public function test_the_admin_area_is_for_admins_only(): void
    {
        foreach (['/admin/carriers', '/admin/carriers/create', '/admin/locations', '/admin/locations/create', '/admin/users', '/admin/users/create'] as $url) {
            $this->app['auth']->forgetGuards();
        
            $this->get($url)->assertRedirect('/login');
            $this->actingAs($this->userWithRole(UserRole::Operator))->get($url)->assertForbidden();
            $this->actingAs($this->userWithRole(UserRole::Customer))->get($url)->assertForbidden();
            $this->actingAs($this->admin())->get($url)->assertOk();
        }

        $operator = $this->userWithRole(UserRole::Operator);
        $this->actingAs($operator)->post('/admin/carriers', ['name' => 'X', 'code' => 'X'])->assertForbidden();
        $this->actingAs($operator)->post('/admin/users', ['name' => 'X'])->assertForbidden();
    }

    public function test_the_admin_menu_is_only_visible_to_admins(): void
    {
        $this->actingAs($this->admin())->get('/shipments')->assertSee('Audit log');
        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/shipments')->assertDontSee('Audit log');
    }

    // ------------------------------------------------------------------ carriers

    public function test_an_admin_can_create_and_edit_a_carrier(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/carriers', [
            'name' => 'Blue Sea Lines', 'code' => 'bsl', 'contact_email' => 'ops@bsl.test', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.carriers.index'));

        $carrier = Carrier::where('name', 'Blue Sea Lines')->firstOrFail();
        $this->assertSame('BSL', $carrier->code);          // codes are stored in upper case
        $this->assertTrue($carrier->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'carrier.created', 'user_id' => $admin->id]);

        // Saving with its own name and code is fine, and it can be deactivated.
        $this->actingAs($admin)->followingRedirects()->put("/admin/carriers/{$carrier->id}", [
            'name' => 'Blue Sea Lines', 'code' => 'BSL', 'contact_email' => '', 'is_active' => '0',
        ])->assertOk();

        $this->assertFalse($carrier->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'carrier.updated']);

        // Inactive carriers are no longer offered for new shipments.
        $this->actingAs($admin)->get('/shipments/create')->assertOk()->assertDontSee('Blue Sea Lines');
    }

    public function test_carrier_input_is_validated(): void
    {
        $admin = $this->admin();
        Carrier::factory()->create(['name' => 'Taken Name', 'code' => 'TKN']);

        $this->actingAs($admin)->post('/admin/carriers', ['name' => 'Taken Name', 'code' => 'tkn'])
            ->assertSessionHasErrors(['name', 'code']);

        $this->actingAs($admin)->post('/admin/carriers', ['name' => 'Ok', 'code' => 'bad code!', 'contact_email' => 'nope'])
            ->assertSessionHasErrors(['code', 'contact_email']);

        $this->actingAs($admin)->post('/admin/carriers', [])->assertSessionHasErrors(['name', 'code']);
    }

    // ------------------------------------------------------------------ locations

    public function test_an_admin_can_create_edit_and_search_ports(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/locations', [
            'name' => 'Test Harbour', 'code' => 'idtst', 'city' => 'Testville', 'country_code' => 'id',
            'latitude' => '-6.1', 'longitude' => '106.8',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.locations.index'));

        $location = Location::where('name', 'Test Harbour')->firstOrFail();
        $this->assertSame('IDTST', $location->code);
        $this->assertSame('ID', $location->country_code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.created']);

        $this->actingAs($admin)->put("/admin/locations/{$location->id}", [
            'name' => 'Test Harbour', 'code' => 'IDTST', 'city' => 'New Testville', 'country_code' => 'ID',
            'latitude' => '-6.2', 'longitude' => '106.9',
        ])->assertSessionHasNoErrors();
        $this->assertSame('New Testville', $location->fresh()->city);

        Location::factory()->create(['name' => 'Another Port', 'city' => 'Elsewhere']);
        $this->actingAs($admin)->get('/admin/locations?search=Testville')
            ->assertOk()->assertSee('Test Harbour')->assertDontSee('Another Port');
    }

    public function test_port_input_is_validated(): void
    {
        $admin = $this->admin();
        Location::factory()->create(['code' => 'DUPLI']);

        $this->actingAs($admin)->post('/admin/locations', [
            'name' => 'X', 'code' => 'dupli', 'city' => 'Y', 'country_code' => 'IDN', 'latitude' => 95, 'longitude' => 190,
        ])->assertSessionHasErrors(['code', 'country_code', 'latitude', 'longitude']);
    }

    // ------------------------------------------------------------------ users

    public function test_an_admin_can_create_a_user_and_the_password_is_hashed_and_never_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Nina Operator', 'email' => 'nina@example.com', 'role' => 'operator',
            'password' => 'Sup3r-secret!', 'password_confirmation' => 'Sup3r-secret!',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'nina@example.com')->firstOrFail();
        $this->assertSame(UserRole::Operator, $user->role);
        $this->assertTrue(Hash::check('Sup3r-secret!', $user->password));
        $this->assertNotNull($user->email_verified_at);

        $log = AuditLog::where('action', 'user.created')->firstOrFail();
        $this->assertStringNotContainsString('Sup3r-secret!', json_encode($log->new_values));
        $this->assertStringNotContainsString($user->password, json_encode($log->new_values));
    }

    public function test_user_input_is_validated(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'A', 'email' => 'taken@example.com', 'role' => 'superuser', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'role', 'password']);

        $this->assertDatabaseMissing('users', ['name' => 'A']);
    }

    public function test_an_admin_can_edit_another_user_and_keep_or_change_the_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => UserRole::Operator]); // factory password: "password"

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Renamed', 'email' => $user->email, 'role' => 'admin', 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertSame('Renamed', $fresh->name);
        $this->assertSame(UserRole::Admin, $fresh->role);
        $this->assertTrue(Hash::check('password', $fresh->password)); // blank = unchanged

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Renamed', 'email' => $user->email, 'role' => 'admin',
            'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.updated']);
    }

    public function test_an_admin_cannot_change_their_own_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'operator',
        ])->assertSessionHasErrors('role');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_a_customer_with_shipments_cannot_become_staff(): void
    {
        $admin = $this->admin();
        $owner = $this->userWithRole(UserRole::Customer);
        $this->shipmentFor($owner, ShipmentStatus::InTransit);
        $idle = $this->userWithRole(UserRole::Customer);

        $this->actingAs($admin)->put("/admin/users/{$owner->id}", [
            'name' => $owner->name, 'email' => $owner->email, 'role' => 'operator',
        ])->assertSessionHasErrors('role');
        $this->assertSame(UserRole::Customer, $owner->fresh()->role);

        $this->actingAs($admin)->put("/admin/users/{$idle->id}", [
            'name' => $idle->name, 'email' => $idle->email, 'role' => 'operator',
        ])->assertSessionHasNoErrors();
        $this->assertSame(UserRole::Operator, $idle->fresh()->role);
    }

    public function test_users_can_be_searched_and_filtered_by_role(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Findable Customer', 'role' => UserRole::Customer]);
        User::factory()->create(['name' => 'Other Operator', 'role' => UserRole::Operator]);

        $this->actingAs($admin)->get('/admin/users?search=Findable')
            ->assertOk()->assertSee('Findable Customer')->assertDontSee('Other Operator');

        $this->actingAs($admin)->get('/admin/users?role=operator')
            ->assertOk()->assertSee('Other Operator')->assertDontSee('Findable Customer');

        $this->actingAs($admin)->get('/admin/users?role=superuser')->assertSessionHasErrors('role');
    }
}
