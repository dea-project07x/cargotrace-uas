<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function log(?User $user, string $action, string $entity = 'Shipment', array $new = [], ?Carbon $at = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => 1,
            'old_values' => null,
            'new_values' => $new ?: null,
            'ip_address' => '127.0.0.1',
            'created_at' => $at ?? now(),
        ]);
    }

    public function test_only_admins_can_read_the_audit_log(): void
    {
        $this->get('/admin/audit-logs')->assertRedirect('/login');
        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Customer))->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Admin))->get('/admin/audit-logs')->assertOk()->assertSee('Audit log');
    }

    public function test_entries_show_who_did_what(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $operator = User::factory()->create(['name' => 'Olivia Operator', 'role' => UserRole::Operator]);
        $this->log($operator, 'shipment.created', 'Shipment', ['shipment_number' => 'CT-TEST-1']);
        $this->log(null, 'shipment.delay_evaluated');

        $this->actingAs($admin)->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('Olivia Operator')
            ->assertSee('shipment.created')
            ->assertSee('CT-TEST-1')
            ->assertSee('System');
    }

    public function test_stored_values_are_escaped(): void
    {
        $this->log(null, 'carrier.updated', 'Carrier', ['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->userWithRole(UserRole::Admin))->get('/admin/audit-logs')
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_log_can_be_filtered(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $operator = $this->userWithRole(UserRole::Operator);
        $this->log($operator, 'shipment.created', 'Shipment', [], Carbon::parse('2026-11-20 10:00:00'));
        $this->log($admin, 'carrier.created', 'Carrier', [], Carbon::parse('2026-10-01 10:00:00'));

        $this->actingAs($admin)->get('/admin/audit-logs?action=carrier.created')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('action')->all() === ['carrier.created']);

        $this->actingAs($admin)->get('/admin/audit-logs?entity_type=Shipment')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('action')->all() === ['shipment.created']);

        $this->actingAs($admin)->get('/admin/audit-logs?user_id='.$operator->id)
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('action')->all() === ['shipment.created']);

        $this->actingAs($admin)->get('/admin/audit-logs?from=2026-11-01')
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('action')->all() === ['shipment.created']);

        $this->actingAs($admin)->get('/admin/audit-logs?from=2026-10-01&to=2026-10-01') // the whole last day counts
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('action')->all() === ['carrier.created']);
    }

    public function test_an_invalid_date_range_is_rejected(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get('/admin/audit-logs?from=2026-11-10&to=2026-11-01')
            ->assertSessionHasErrors('to');
    }

    public function test_application_actions_are_recorded(): void
    {
        $operator = $this->userWithRole(UserRole::Operator);
        $customer = $this->userWithRole(UserRole::Customer);

        $this->actingAs($operator)->post('/shipments', $this->shipmentPayload($customer))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created', 'user_id' => $operator->id]);
    }
}
