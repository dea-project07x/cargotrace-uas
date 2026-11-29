<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use RefreshDatabase;

    private function row(float $wind, float $rain, int $code, float $temp = 28.0): array
    {
        return [
            'latitude' => 1.0,
            'longitude' => 103.0,
            'current' => [
                'time' => '2026-11-28T10:00',
                'interval' => 900,
                'temperature_2m' => $temp,
                'precipitation' => $rain,
                'weather_code' => $code,
                'wind_speed_10m' => $wind,
            ],
        ];
    }

    private function ports(int $count)
    {
        return Location::factory()->count($count)->create()->sortBy('id')->values();
    }

    public function test_it_maps_the_api_answer_to_severity_items(): void
    {
        $ports = $this->ports(2);
        Http::fake(['api.open-meteo.com/*' => Http::response([$this->row(10, 0, 1), $this->row(70, 5, 82)])]);

        $result = app(WeatherService::class)->forLocations($ports);

        $this->assertTrue($result['available']);
        $this->assertSame('live', $result['source']);
        $this->assertNull($result['error']);
        $this->assertCount(2, $result['items']);
        $this->assertSame($ports[0]->id, $result['items'][0]['location_id']);
        $this->assertSame('LOW', $result['items'][0]['level']);
        $this->assertSame('HIGH', $result['items'][1]['level']);
        $this->assertSame('Violent showers', $result['items'][1]['condition']);

        Http::assertSentCount(1); // one request for all ports
    }

    public function test_a_single_location_answer_is_an_object_not_a_list(): void
    {
        $ports = $this->ports(1);
        Http::fake(['api.open-meteo.com/*' => Http::response($this->row(12, 0, 2))]);

        $result = app(WeatherService::class)->forLocations($ports);

        $this->assertTrue($result['available']);
        $this->assertCount(1, $result['items']);
        $this->assertSame('Partly cloudy', $result['items'][0]['condition']);
    }

    public function test_results_are_cached(): void
    {
        $ports = $this->ports(1);
        Http::fake(['api.open-meteo.com/*' => Http::response($this->row(10, 0, 0))]);

        $service = app(WeatherService::class);
        $first = $service->forLocations($ports);
        $second = $service->forLocations($ports);

        $this->assertSame('live', $first['source']);
        $this->assertSame('cache', $second['source']);
        Http::assertSentCount(1);
    }

    public function test_http_errors_degrade_gracefully(): void
    {
        $ports = $this->ports(2);
        Http::fake(['api.open-meteo.com/*' => Http::response('boom', 500)]);

        $result = app(WeatherService::class)->forLocations($ports);

        $this->assertFalse($result['available']);
        $this->assertSame([], $result['items']);
        $this->assertNotEmpty($result['error']);
    }

    public function test_timeouts_degrade_gracefully(): void
    {
        $ports = $this->ports(1);
        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out')]);

        $result = app(WeatherService::class)->forLocations($ports);

        $this->assertFalse($result['available']);
        $this->assertSame([], $result['items']);
    }

    public function test_empty_or_malformed_answers_are_treated_as_unavailable(): void
    {
        $ports = $this->ports(2);

        Http::fake(['api.open-meteo.com/*' => Http::response([])]);
        $this->assertFalse(app(WeatherService::class)->forLocations($ports)['available']);

        Http::fake(['api.open-meteo.com/*' => Http::response(['error' => true, 'reason' => 'Invalid coordinates'])]);
        $this->assertFalse(app(WeatherService::class)->forLocations($ports)['available']);
    }

    public function test_the_last_known_data_is_used_when_the_api_fails_later(): void
    {
        config(['cargotrace.weather.cache_minutes' => 0]); // never "fresh", but the stale copy is kept for a day

        $ports = $this->ports(1);
        Http::fake(['api.open-meteo.com/*' => Http::sequence()
            ->push($this->row(10, 0, 0))
            ->push('boom', 500)]);

        $service = app(WeatherService::class);
        $first = $service->forLocations($ports);
        $second = $service->forLocations($ports);

        $this->assertSame('live', $first['source']);
        $this->assertTrue($second['available']);
        $this->assertSame('stale', $second['source']);
        $this->assertCount(1, $second['items']);
        $this->assertNotEmpty($second['error']);
    }

    public function test_no_locations_means_no_request(): void
    {
        Http::fake();

        $result = app(WeatherService::class)->forLocations(collect());

        $this->assertTrue($result['available']);
        $this->assertSame([], $result['items']);
        Http::assertNothingSent();
    }

    public function test_the_api_key_comes_from_configuration(): void
    {
        config(['cargotrace.weather.api_key' => 'secret-from-env']);
        Http::fake(['api.open-meteo.com/*' => Http::response($this->row(10, 0, 0))]);

        app(WeatherService::class)->forLocations($this->ports(1));

        Http::assertSent(fn ($request) => str_contains($request->url(), 'apikey=secret-from-env'));
    }
}
