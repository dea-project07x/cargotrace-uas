<?php

namespace App\Services;

use App\Models\Location;
use App\Support\WeatherSeverity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Current weather for a set of ports from the Open-Meteo API (one request for all ports).
 *
 * Failure handling: timeout / network error / HTTP error / empty or malformed answer never
 * break the page. The service answers with the last known data (source "stale") or, when
 * there is none, with available = false and a readable message.
 */
class WeatherService
{
    /**
     * @param Collection<int, Location> $locations
     * @return array{available: bool, source: string, fetched_at: ?string, error: ?string, items: array<int, array<string, mixed>>}
     */
    public function forLocations(Collection $locations): array
    {
        $locations = $locations->values();

        if ($locations->isEmpty()) {
            return ['available' => true, 'source' => 'none', 'fetched_at' => null, 'error' => null, 'items' => []];
        }

        $key = 'weather:'.md5($locations->map(fn (Location $l) => $l->id.':'.$l->latitude.','.$l->longitude)->implode('|'));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return ['source' => 'cache'] + $cached;
        }

        try {
            $payload = $this->fetch($locations);

            Cache::put($key, $payload, now()->addMinutes((int) config('cargotrace.weather.cache_minutes', 15)));
            Cache::put($key.':stale', $payload, now()->addDay());

            return $payload;
        } catch (Throwable $e) {
            Log::warning('Weather API request failed: '.$e->getMessage());

            $stale = Cache::get($key.':stale');
            if (is_array($stale)) {
                return [
                    'source' => 'stale',
                    'error' => 'Live weather is temporarily unavailable. Showing the last known data.',
                ] + $stale;
            }

            return [
                'available' => false,
                'source' => 'none',
                'fetched_at' => null,
                'error' => 'The weather service is unavailable right now. Please try again later.',
                'items' => [],
            ];
        }
    }

    /**
     * @param Collection<int, Location> $locations
     * @return array{available: bool, source: string, fetched_at: string, error: null, items: array<int, array<string, mixed>>}
     */
    private function fetch(Collection $locations): array
    {
        $params = [
            'latitude' => $locations->map(fn (Location $l) => number_format((float) $l->latitude, 4, '.', ''))->implode(','),
            'longitude' => $locations->map(fn (Location $l) => number_format((float) $l->longitude, 4, '.', ''))->implode(','),
            'current' => 'temperature_2m,precipitation,weather_code,wind_speed_10m',
            'wind_speed_unit' => 'kmh',
            'timezone' => 'UTC',
        ];

        if ($apiKey = config('cargotrace.weather.api_key')) {
            $params['apikey'] = $apiKey;
        }

        $response = Http::acceptJson()
            ->timeout((int) config('cargotrace.weather.timeout', 8))
            ->get((string) config('cargotrace.weather.url'), $params);

        if ($response->failed()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('Malformed weather response');
        }

        // One location answers with an object, several locations with a list of objects.
        $rows = isset($json['current']) ? [$json] : array_values($json);

        $items = [];
        foreach ($locations as $index => $location) {
            $row = $rows[$index] ?? null;
            $current = is_array($row) ? ($row['current'] ?? null) : null;

            if (! is_array($current) || ! isset($current['wind_speed_10m'], $current['weather_code'])) {
                continue; // no data for this port
            }

            $wind = (float) $current['wind_speed_10m'];
            $rain = (float) ($current['precipitation'] ?? 0);
            $code = (int) $current['weather_code'];
            $assessment = WeatherSeverity::assess($wind, $rain, $code);

            $items[] = [
                'location_id' => $location->id,
                'temperature' => isset($current['temperature_2m']) ? round((float) $current['temperature_2m'], 1) : null,
                'wind_kmh' => round($wind, 1),
                'precipitation_mm' => round($rain, 1),
                'weather_code' => $code,
                'condition' => $assessment['condition'],
                'severity' => $assessment['severity'],
                'level' => $assessment['level'],
                'level_label' => $assessment['label'],
                'observed_at' => $current['time'] ?? null,
            ];
        }

        if ($items === []) {
            throw new RuntimeException('Empty weather response');
        }

        return [
            'available' => true,
            'source' => 'live',
            'fetched_at' => now()->toIso8601String(),
            'error' => null,
            'items' => $items,
        ];
    }
}
