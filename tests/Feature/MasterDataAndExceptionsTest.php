<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\ShipmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class MasterDataAndExceptionsTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_admins_can_access_master_data_overview(): void
    {
        $this->get('/admin/master-data')->assertRedirect('/login');
        $this->actingAs($this->userWithRole(UserRole::Customer))->get('/admin/master-data')->assertForbidden();
        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/admin/master-data')->assertForbidden();

        Carrier::factory()->create(['is_active' => true]);
        Carrier::factory()->create(['is_active' => false]);

        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)
            ->get('/admin/master-data')
            ->assertOk()
            ->assertSee('Master data')
            ->assertSee('Carriers')
            ->assertSee('Ports')
            ->assertSee('Users');
    }

    public function test_carriers_can_be_searched_and_filtered_by_status(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        Carrier::factory()->create(['name' => 'Pacific Star', 'code' => 'PST', 'is_active' => true]);
        Carrier::factory()->create(['name' => 'Dormant Line', 'code' => 'DMT', 'is_active' => false]);

        $this->actingAs($admin)
            ->get('/admin/carriers?search=Pacific')
            ->assertOk()
            ->assertSee('Pacific Star')
            ->assertDontSee('Dormant Line');

        $this->actingAs($admin)
            ->get('/admin/carriers?status=inactive')
            ->assertOk()
            ->assertSee('Dormant Line')
            ->assertDontSee('Pacific Star');
    }

    public function test_exceptions_page_is_scoped_by_role_and_filterable(): void
    {
        $customerA = $this->userWithRole(UserRole::Customer);
        $customerB = $this->userWithRole(UserRole::Customer);
        $operator = $this->userWithRole(UserRole::Operator);

        $shipmentA = $this->shipmentFor($customerA);
        $shipmentA->shipment_number = 'CT-EXC-A';
        $shipmentA->save();

        $shipmentB = $this->shipmentFor($customerB);
        $shipmentB->shipment_number = 'CT-EXC-B';
        $shipmentB->save();

        $excA = ShipmentException::create([
            'shipment_id' => $shipmentA->id,
            'type' => ExceptionType::CustomsHold->value,
            'severity' => Severity::High->value,
            'description' => 'Awaiting customs clearance',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);

        $excB = ShipmentException::create([
            'shipment_id' => $shipmentB->id,
            'type' => ExceptionType::WeatherDelay->value,
            'severity' => Severity::Low->value,
            'description' => 'Minor storm delay',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);
        $excB->status = ExceptionStatus::Resolved;
        $excB->resolution_notes = 'Vessel resumed course';
        $excB->resolved_at = now();
        $excB->save();

        // Customer A sees only their own shipment's exception and cannot manage it.
        $this->actingAs($customerA)
            ->get('/exceptions')
            ->assertOk()
            ->assertSee('CT-EXC-A')
            ->assertDontSee('CT-EXC-B')
            ->assertDontSee('Start investigating');

        // Operator sees all exceptions and can filter by status/severity/search.
        $this->actingAs($operator)
            ->get('/exceptions')
            ->assertOk()
            ->assertSee('CT-EXC-A')
            ->assertSee('CT-EXC-B')
            ->assertSee('Start investigating');

        $this->actingAs($operator)
            ->get('/exceptions?status=RESOLVED')
            ->assertOk()
            ->assertSee('CT-EXC-B')
            ->assertDontSee('CT-EXC-A');

        $this->actingAs($operator)
            ->get('/exceptions?severity=HIGH&search=customs')
            ->assertOk()
            ->assertSee('CT-EXC-A')
            ->assertDontSee('CT-EXC-B');
    }

    public function test_staff_can_update_exception_status_from_exceptions_page(): void
    {
        $operator = $this->userWithRole(UserRole::Operator);
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => ExceptionType::PortCongestion->value,
            'severity' => Severity::Medium->value,
            'description' => 'Berth queue delay',
            'detected_at' => now(),
            'reported_by' => $operator->id,
        ]);

        $this->actingAs($operator)
            ->patch("/exceptions/{$exception->id}", [
                'status' => ExceptionStatus::Investigating->value,
                'redirect_to' => 'index',
            ])
            ->assertRedirect(route('exceptions.index'));

        $this->assertSame(ExceptionStatus::Investigating, $exception->fresh()->status);

        $this->actingAs($operator)
            ->patch("/exceptions/{$exception->id}", [
                'status' => ExceptionStatus::Resolved->value,
                'resolution_notes' => 'Berth assigned and unloaded',
                'redirect_to' => 'index',
            ])
            ->assertRedirect(route('exceptions.index'));

        $fresh = $exception->fresh();
        $this->assertSame(ExceptionStatus::Resolved, $fresh->status);
        $this->assertSame('Berth assigned and unloaded', $fresh->resolution_notes);
        $this->assertNotNull($fresh->resolved_at);
    }
}
