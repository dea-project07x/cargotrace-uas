<?php

namespace App\Support;

/**
 * Deterministic "weather severity" (0-100) of the CURRENT conditions at a port, built from
 * wind speed, precipitation and the WMO weather code. It describes how rough the weather is
 * right now. It is context for operators and is NOT a prediction of delays.
 *
 *   severity = 0.5 * wind(0-80 km/h) + 0.3 * rain(0-10 mm/h) + 0.2 * weather code score
 *   < 25 Calm (LOW), < 50 Moderate (MEDIUM), otherwise Severe (HIGH)
 */
final class WeatherSeverity
{
    private const CODE_SCORES = [
        45 => 40, 48 => 40,
        51 => 20, 53 => 20, 55 => 25, 56 => 50, 57 => 50,
        61 => 30, 63 => 50, 65 => 70, 66 => 70, 67 => 70,
        71 => 30, 73 => 50, 75 => 70, 77 => 40,
        80 => 30, 81 => 50, 82 => 80, 85 => 50, 86 => 75,
        95 => 90, 96 => 100, 99 => 100,
    ];

    private const CONDITIONS = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Freezing fog',
        51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Heavy drizzle', 56 => 'Freezing drizzle', 57 => 'Heavy freezing drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 66 => 'Freezing rain', 67 => 'Heavy freezing rain',
        71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow', 77 => 'Snow grains',
        80 => 'Light showers', 81 => 'Showers', 82 => 'Violent showers', 85 => 'Snow showers', 86 => 'Heavy snow showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm with hail', 99 => 'Severe thunderstorm with hail',
    ];

    /** @return array{severity: int, level: string, label: string, condition: string} */
    public static function assess(float $windKmh, float $precipitationMm, int $weatherCode): array
    {
        $wind = min(100.0, max(0.0, $windKmh) / 80 * 100);
        $rain = min(100.0, max(0.0, $precipitationMm) / 10 * 100);
        $code = self::CODE_SCORES[$weatherCode] ?? 0;

        $severity = (int) round(0.5 * $wind + 0.3 * $rain + 0.2 * $code);

        [$level, $label] = match (true) {
            $severity >= 50 => ['HIGH', 'Severe'],
            $severity >= 25 => ['MEDIUM', 'Moderate'],
            default => ['LOW', 'Calm'],
        };

        return [
            'severity' => $severity,
            'level' => $level,
            'label' => $label,
            'condition' => self::CONDITIONS[$weatherCode] ?? 'Unknown',
        ];
    }
}
