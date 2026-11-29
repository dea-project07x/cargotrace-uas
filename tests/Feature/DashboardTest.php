<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Location;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * 5 shipments for one customer:
     *  A in transit (on time) | B in transit (delayed 7h, MEDIUM, open exception)
     *  C delivered on time (resolved exception, 3h to resolve) | D delivered late 3h (LOW) | E cancelled
     *
     * @return array<string, \App\Models\Shipment>
     */
    private function scenario(User $customer): array
    {
        $a = $this->shipmentFor($customer, ShipmentStatus::InTransit);
        $b = $this->shipmentFor($customer, ShipmentStatus::InTransit);
        $b->forceFill(['is_delayed' => true, 'delay_minutes' => 420, 'delay_severity' => 'MEDIUM', 'delay_reason' => 'test'])->save();
        $c = $this->shipmentFor($customer, ShipmentStatus::Delivered);
        $d = $this->shipmentFor($customer, ShipmentStatus::Delivered);
        $d->forceFill(['is_delayed' => true, 'delay_minutes' => 180, 'delay_severity' => 'LOW'])->save();
        $e = $this->shipmentFor($customer, ShipmentStatus::Cancelled);

        ShipmentException::forceCreate([
            'shipment_id' => $b->id, 'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'status' => 'OPEN',
            'description' => 'Held at customs.', 'detected_at' => now()->subHour(), 'reported_by' => $b->created_by,
        ]);
        ShipmentException::forceCreate([
            'shipment_id' => $c->id, 'type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'status' => 'RESOLVED',
            'description' => 'Cleared.', 'detected_at' => now()->subHours(5), 'resolved_at' => now()->subHours(2),
            'reported_by' => $c->created_by,
        ]);

        return compact('a', 'b', 'c', 'd', 'e');
    }

    public function test_guests_cannot_open_the_dashboard_or_its_data(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->getJson('/dashboard/data')->assertUnauthorized();
        $this->getJson('/dashboard/weather')->assertUnauthorized();
    }

    public function test_the_page_renders_for_every_role(): void
    {
        foreach ([UserRole::Admin, UserRole::Operator, UserRole::Customer] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get('/dashboard')
                ->assertOk()
                ->assertSee('Global Intelligence Dashboard')
                ->assertSee('id="dash-map"', false);
        }
    }

    public function test_the_page_renders_with_no_data_at_all(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn (array $s) => $s['kpis']['total'] === 0
                && $s['kpis']['on_time_rate'] === null
                && $s['kpis']['avg_delay_hours'] === null
                && $s['positions'] === []);
    }

    public function test_kpis_are_calculated_from_the_database(): void
    {
        $this->scenario($this->userWithRole(UserRole::Customer));

        $this->actingAs($this->userWithRole(UserRole::Operator))
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', function (array $s) {
                $k = $s['kpis'];

                return $k['total'] === 5
                    && $k['active'] === 2
                    && $k['in_transit'] === 2
                    && $k['delivered'] === 2
                    && $k['delayed'] === 1                      // only B is active AND delayed
                    && $k['open_exceptions'] === 1
                    && abs($k['delay_rate'] - 50.0) < 0.01      // B and D of 4 non-cancelled
                    && abs($k['exception_rate'] - 40.0) < 0.01  // B and C of 5
                    && abs($k['on_time_rate'] - 50.0) < 0.01    // C of 2 delivered
                    && abs($k['avg_delay_hours'] - 5.0) < 0.01  // (420 + 180) / 2 minutes
                    && abs($k['avg_resolution_hours'] - 3.0) < 0.01;
            });
    }

    public function test_charts_attention_list_and_ports_come_from_the_database(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipments = $this->scenario($customer);

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get('/dashboard')
            ->assertViewHas('stats', function (array $s) use ($shipments) {
                $delay = collect($s['charts']['delay'])->pluck('count', 'key')->all();
                $status = collect($s['charts']['status'])->pluck('count', 'key')->all();

                return $delay === ['ON_TIME' => 2, 'LOW' => 1, 'MEDIUM' => 1, 'HIGH' => 0]
                    && $status['IN_TRANSIT'] === 2 && $status['DELIVERED'] === 2 && $status['CANCELLED'] === 1
                    && count($s['charts']['carriers']) === 4                       // cancelled shipment excluded
                    && count($s['charts']['arrivals']['labels']) === 22
                    && $s['charts']['exceptions'][0]['open'] === 1 && $s['charts']['exceptions'][0]['resolved'] === 1
                    && count($s['attention']) === 1
                    && $s['attention'][0]['number'] === $shipments['b']->shipment_number
                    && count($s['ports']) === 10;                                   // 5 shipments x 2 ports
            });
    }

    public function test_customers_only_see_their_own_numbers_and_ports(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $this->scenario($alice);
        $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit); // someone else's

        $this->actingAs($alice)->get('/dashboard')
            ->assertViewHas('stats', fn (array $s) => $s['kpis']['total'] === 5 && count($s['ports']) === 10);

        $this->actingAs($this->userWithRole(UserRole::Operator))->get('/dashboard')
            ->assertViewHas('stats', fn (array $s) => $s['kpis']['total'] === 6 && count($s['ports']) === 12);
    }

    public function test_map_positions_use_the_latest_event_with_coordinates(): void
    {
        $customer = $this->userWithRole(UserRole::Customer);
        $shipment = $this->shipmentFor($customer, ShipmentStatus::InTransit);
        $this->shipmentFor($customer, ShipmentStatus::Booked); // no position yet

        foreach ([[5, 1.25, 103.5], [3, 3.0, 101.4]] as [$hours, $lat, $lng]) {
            TrackingEvent::create([
                'shipment_id' => $shipment->id, 'event_type' => 'UPDATE', 'is_exception' => false,
                'latitude' => $lat, 'longitude' => $lng, 'occurred_at' => now()->subHours($hours),
                'created_by' => $shipment->created_by,
            ]);
        }

        $this->actingAs($customer)->getJson('/dashboard/data')
            ->assertOk()
            ->assertJsonCount(1, 'positions')
            ->assertJsonPath('positions.0.number', $shipment->shipment_number)
            ->assertJsonPath('positions.0.lat', fn ($lat) => abs($lat - 3.0) < 1e-9);   
 }

    public function test_the_data_endpoint_has_the_expected_structure(): void
    {
        $this->scenario($this->userWithRole(UserRole::Customer));

        $this->actingAs($this->userWithRole(UserRole::Operator))->getJson('/dashboard/data')
            ->assertOk()
            ->assertJsonStructure([
                'kpis' => ['total', 'active', 'in_transit', 'delivered', 'delayed', 'open_exceptions', 'delay_rate', 'exception_rate', 'on_time_rate', 'avg_delay_hours', 'avg_resolution_hours', 'ports'],
                'charts' => ['status', 'delay', 'carriers', 'arrivals' => ['labels', 'values'], 'exceptions'],
                'attention', 'ports', 'positions', 'generated_at',
            ]);
    }

    public function test_the_weather_endpoint_returns_severity_per_port(): void
    {
        $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit); // creates 2 ports
        $ports = Location::query()->orderBy('id')->get();

        Http::fake(['api.open-meteo.com/*' => Http::response([
            ['current' => ['time' => '2026-11-28T10:00', 'temperature_2m' => 28, 'precipitation' => 0, 'weather_code' => 1, 'wind_speed_10m' => 10]],
            ['current' => ['time' => '2026-11-28T10:00', 'temperature_2m' => 12, 'precipitation' => 5, 'weather_code' => 82, 'wind_speed_10m' => 70]],
        ])]);

        $this->actingAs($this->userWithRole(UserRole::Operator))->getJson('/dashboard/weather')
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.location_id', $ports[0]->id)
            ->assertJsonPath('items.0.level', 'LOW')
            ->assertJsonPath('items.1.level', 'HIGH');
    }

    public function test_the_weather_endpoint_survives_an_api_failure(): void
    {
        $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit);
        Http::fake(['api.open-meteo.com/*' => Http::response('Service Unavailable', 503)]);

        $this->actingAs($this->userWithRole(UserRole::Operator))->getJson('/dashboard/weather')
            ->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonPath('items', []);
    }

    public function test_customers_only_trigger_weather_for_their_own_ports(): void
    {
        $alice = $this->userWithRole(UserRole::Customer);
        $this->shipmentFor($alice, ShipmentStatus::InTransit);                                   // 2 ports
        $this->shipmentFor($this->userWithRole(UserRole::Customer), ShipmentStatus::InTransit);  // 2 other ports

        Http::fake(['api.open-meteo.com/*' => Http::response([
            ['current' => ['time' => 't', 'temperature_2m' => 20, 'precipitation' => 0, 'weather_code' => 0, 'wind_speed_10m' => 5]],
            ['current' => ['time' => 't', 'temperature_2m' => 21, 'precipitation' => 0, 'weather_code' => 0, 'wind_speed_10m' => 6]],
        ])]);

        $this->actingAs($alice)->getJson('/dashboard/weather')->assertOk()->assertJsonCount(2, 'items');

        Http::assertSent(fn ($request) => count(explode(',', $request['latitude'])) === 2);
    }
}
