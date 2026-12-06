<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class ShipmentWebFormsTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function minute($date = null): string
    {
        return ($date ?? now())->format('Y-m-d\TH:i'); // what a datetime-local input sends
    }

    // ------------------------------------------------------------------ create / edit / delete

    public function test_only_staff_can_open_the_create_form(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->get('/shipments/create')->assertOk()->assertSee('New shipment')->assertSee('Create shipment');

        $customer = $this->userWithRole(UserRole::Customer);
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customer)->post('/shipments', $this->shipmentPayload($customer))->assertForbidden();
    }

    public function test_staff_can_create_a_shipment_from_the_form(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post('/shipments', $this->shipmentPayload($customer))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('shipments.show', Shipment::query()->latest('id')->first() ?? 1));

        $shipment = Shipment::firstOrFail();
        $this->assertSame(ShipmentStatus::Created, $shipment->status);
        $this->assertDatabaseCount('shipment_items', 1);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'CREATED']);
    }

    public function test_empty_item_rows_are_ignored_by_the_web_form_but_not_by_the_api(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $operator = $this->userWithRole(UserRole::Operator);

        $payload = $this->shipmentPayload($customer);
        $payload['items'] = [
            ['description' => '', 'quantity' => 1, 'unit_weight_kg' => ''],
            ['description' => 'Real item', 'quantity' => 3, 'unit_weight_kg' => '1.5'],
        ];

        $this->actingAs($operator)->post('/shipments', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('shipment_items', 1);

        // The JSON API stays strict.
        $this->actingAs($operator)->postJson('/api/shipments', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['items.0.description']);
    }

    public function test_the_create_form_reports_validation_errors(): void
    {
        $operator = $this->userWithRole(UserRole::Operator);

        $this->actingAs($operator)->post('/shipments', [])
            ->assertSessionHasErrors(['customer_id', 'carrier_id', 'origin_id', 'destination_id', 'cargo_type', 'weight_kg']);

        $payload = $this->shipmentPayload($this->userWithRole(UserRole::Customer));
        $payload['destination_id'] = $payload['origin_id'];
        $payload['expected_arrival_at'] = now()->subDay()->toIso8601String();

        $this->actingAs($operator)->post('/shipments', $payload)
            ->assertSessionHasErrors(['destination_id', 'expected_arrival_at']);

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_staff_can_edit_a_shipment_but_customers_and_finished_shipments_are_protected(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::Booked);
        $operator = $this->userWithRole(UserRole::Operator);

        $this->actingAs($operator)->get("/shipments/{$shipment->id}/edit")
            ->assertOk()->assertSee('Edit shipment')->assertSee($shipment->cargo_type);

        $this->actingAs($operator)->put("/shipments/{$shipment->id}", ['cargo_type' => 'Books'])
            ->assertRedirect(route('shipments.show', $shipment))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'cargo_type' => 'Books', 'status' => 'BOOKED']);

        $this->actingAs($customer)->get("/shipments/{$shipment->id}/edit")->assertForbidden();
        $this->actingAs($customer)->put("/shipments/{$shipment->id}", ['cargo_type' => 'x'])->assertForbidden();

        $delivered = $this->shipmentFor($customer, ShipmentStatus::Delivered);
        $this->actingAs($operator)->get("/shipments/{$delivered->id}/edit")->assertForbidden();
    }

    public function test_only_admins_can_delete_early_stage_shipments(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $created = $this->shipmentFor($customer);
        $inTransit = $this->shipmentFor($customer, ShipmentStatus::InTransit);

        $this->actingAs($this->userWithRole(UserRole::Operator))->delete("/shipments/{$created->id}")->assertForbidden();

        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin)->delete("/shipments/{$inTransit->id}")->assertForbidden();
        $this->actingAs($admin)->delete("/shipments/{$created->id}")->assertRedirect(route('shipments.index'));

        $this->assertDatabaseMissing('shipments', ['id' => $created->id]);
        $this->assertDatabaseHas('shipments', ['id' => $inTransit->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.deleted']);
    }

    // ------------------------------------------------------------------ tracking events

    public function test_staff_can_add_a_tracking_event_and_change_the_status(): void
    {
        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer));

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post("/shipments/{$shipment->id}/tracking", [
                'status' => 'BOOKED',
                'event_type' => 'UPDATE',
                'occurred_at' => $this->minute(now()->subHour()),
                'description' => 'Booking confirmed',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(ShipmentStatus::Booked, $shipment->fresh()->status);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'status' => 'BOOKED', 'description' => 'Booking confirmed']);
    }

    public function test_an_invalid_status_transition_comes_back_as_a_form_error(): void
    {
        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer));

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post("/shipments/{$shipment->id}/tracking", [
                'status' => 'DELIVERED',
                'occurred_at' => $this->minute(now()->subHour()),
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(ShipmentStatus::Created, $shipment->fresh()->status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_an_event_in_the_same_minute_as_the_latest_one_is_accepted(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:40'));

        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit);
        TrackingEvent::create([
            'shipment_id' => $shipment->id, 'event_type' => 'UPDATE', 'is_exception' => false,
            'occurred_at' => Carbon::parse('2026-11-30 10:00:30'), 'created_by' => $shipment->created_by,
        ]);

        // The form only sends "10:00", which is earlier than 10:00:30 but in the same minute.
        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post("/shipments/{$shipment->id}/tracking", ['event_type' => 'UPDATE', 'occurred_at' => '2026-11-30T10:00'])
            ->assertSessionHasNoErrors();

        // An earlier minute is still rejected.
        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post("/shipments/{$shipment->id}/tracking", ['event_type' => 'UPDATE', 'occurred_at' => '2026-11-30T09:58'])
            ->assertSessionHasErrors('occurred_at');
    }

    public function test_a_revised_eta_from_the_form_marks_the_shipment_as_delayed(): void
    {
        $shipment = $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit);
        $eta = $shipment->expected_arrival_at->copy()->addHours(7);

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->post("/shipments/{$shipment->id}/tracking", [
                'event_type' => 'UPDATE',
                'occurred_at' => $this->minute(now()->subHour()),
                'estimated_arrival_at' => $this->minute($eta),
            ])
            ->assertSessionHasNoErrors();

        $fresh = $shipment->fresh();
        $this->assertTrue($fresh->is_delayed);
        $this->assertSame('MEDIUM', $fresh->delay_severity->value);
    }

    public function test_customers_cannot_add_tracking_events(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);

        $this->actingAs($customer)
            ->post("/shipments/{$shipment->id}/tracking", ['event_type' => 'UPDATE', 'occurred_at' => $this->minute(now()->subHour())])
            ->assertForbidden();
    }

    // ------------------------------------------------------------------ exceptions

    public function test_staff_can_report_investigate_and_resolve_an_exception(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);
        $operator = $this->userWithRole(UserRole::Operator);

        $this->actingAs($operator)
            ->post("/shipments/{$shipment->id}/exceptions", ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held at customs.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('shipments.show', $shipment));

        $exception = ShipmentException::firstOrFail();
        $this->assertSame('OPEN', $exception->status->value);
        $this->assertSame(1, $customer->notifications()->count());

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])
            ->assertRedirect(route('shipments.show', $shipment));
        $this->assertSame('INVESTIGATING', $exception->fresh()->status->value);

        // Resolving needs notes.
        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'RESOLVED'])
            ->assertSessionHasErrors('resolution_notes');

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'RESOLVED', 'resolution_notes' => 'Cleared by customs.'])
            ->assertSessionHasNoErrors();

        $resolved = $exception->fresh();
        $this->assertSame('RESOLVED', $resolved->status->value);
        $this->assertNotNull($resolved->resolved_at);

        // Resolved is final.
        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'OPEN'])
            ->assertSessionHasErrors('status');
    }

    public function test_customers_cannot_report_or_change_exceptions(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);

        $this->actingAs($customer)
            ->post("/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW', 'description' => 'x'])
            ->assertForbidden();

        $exception = ShipmentException::forceCreate([
            'shipment_id' => $shipment->id, 'type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN',
            'description' => 'Dented.', 'detected_at' => now(), 'reported_by' => $shipment->created_by,
        ]);

        $this->actingAs($customer)->patch("/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])->assertForbidden();
    }

    // ------------------------------------------------------------------ what each role sees

    public function test_the_detail_page_shows_forms_only_to_the_right_people(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);

        $this->actingAs($this->userWithRole(UserRole::Operator))->get("/shipments/{$shipment->id}")
            ->assertOk()
            ->assertSee('Add tracking event')
            ->assertSee('Report an exception')
            ->assertSee('Edit shipment');

        $this->actingAs($customer)->get("/shipments/{$shipment->id}")
            ->assertOk()
            ->assertDontSee('Add tracking event')
            ->assertDontSee('Report an exception')
            ->assertDontSee('Edit shipment');

        $delivered = $this->shipmentFor($customer, ShipmentStatus::Delivered);
        $this->actingAs($this->userWithRole(UserRole::Operator))->get("/shipments/{$delivered->id}")
            ->assertOk()->assertDontSee('Add tracking event');
    }

    public function test_the_new_shipment_button_is_for_staff_only(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/shipments')->assertSee('New shipment');
        $this->actingAs($this->userWithRole(UserRole::Customer))->get('/shipments')->assertDontSee('New shipment');
    }

    // ------------------------------------------------------------------ list filters

    public function test_the_list_can_be_filtered_by_carrier_origin_and_destination(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $a = $this->shipmentFor($customer);
        $b = $this->shipmentFor($customer);
        $operator = $this->userWithRole(UserRole::Operator);

        $this->actingAs($operator)->get('/shipments?carrier_id='.$a->carrier_id)
            ->assertOk()->assertSee($a->shipment_number)->assertDontSee($b->shipment_number);

        $this->actingAs($operator)->get('/shipments?origin_id='.$b->origin_id)
            ->assertOk()->assertSee($b->shipment_number)->assertDontSee($a->shipment_number);

        $this->actingAs($operator)->get('/shipments?destination_id='.$a->destination_id)
            ->assertOk()->assertSee($a->shipment_number)->assertDontSee($b->shipment_number);
    }

    public function test_the_date_range_filter_includes_the_whole_last_day(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $inRange = $this->shipmentFor($customer);
        $inRange->forceFill(['expected_departure_at' => Carbon::parse('2026-12-10 18:30:00')])->save();
        $outside = $this->shipmentFor($customer);
        $outside->forceFill(['expected_departure_at' => Carbon::parse('2026-12-20 09:00:00')])->save();

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->get('/shipments?from=2026-12-10&to=2026-12-10')   // 18:30 is inside "until 10 Dec"
            ->assertOk()
            ->assertSee($inRange->shipment_number)
            ->assertDontSee($outside->shipment_number);
    }

    public function test_customers_only_get_filter_choices_from_their_own_shipments(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $this->shipmentFor($alice);
        $this->shipmentFor($this->userWithRole(UserRole::Customer));

        $this->actingAs($alice)->get('/shipments')
            ->assertOk()
            ->assertViewHas('carriers', fn ($carriers) => $carriers->count() === 1)
            ->assertViewHas('locations', fn ($locations) => $locations->count() === 2);

        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/shipments')
            ->assertViewHas('carriers', fn ($carriers) => $carriers->count() === 2);
    }

    public function test_usd_currency_fields_are_saved_and_displayed(): void
    {
        $operator = $this->userWithRole(UserRole::Operator);
        $customer = $this->userWithRole(UserRole::Customer);
        $payload = $this->shipmentPayload($customer);
        $payload['declared_value_usd'] = 25400.50;
        $payload['freight_cost_usd'] = 1850.00;

        $response = $this->actingAs($operator)->post('/shipments', $payload);
        $shipment = Shipment::latest('id')->firstOrFail();

        $response->assertRedirect(route('shipments.show', $shipment));

        $this->actingAs($operator)->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('$25,400.50')
            ->assertSee('$1,850.00');

        $this->actingAs($operator)->get('/shipments')
            ->assertOk()
            ->assertSee('$25,400.50')
            ->assertSee('Freight $1,850.00');

        $operator->forceFill(['locale' => 'id'])->save();

        $this->actingAs($operator)->get('/shipments')
            ->assertOk()
            ->assertSee('Nilai (IDR)', false)
            ->assertSee('Rp 406.408.000')
            ->assertSee('Biaya kirim Rp 29.600.000');
    }
}
