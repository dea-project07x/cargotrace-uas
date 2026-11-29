<?php

namespace Tests\Unit;

use App\Support\WeatherSeverity;
use PHPUnit\Framework\TestCase;

class WeatherSeverityTest extends TestCase
{
    public function test_calm_weather_is_low(): void
    {
        $result = WeatherSeverity::assess(10, 0, 0);

        $this->assertSame(6, $result['severity']);      // 0.5 * (10/80*100)
        $this->assertSame('LOW', $result['level']);
        $this->assertSame('Calm', $result['label']);
        $this->assertSame('Clear sky', $result['condition']);
    }

    public function test_a_violent_storm_is_high(): void
    {
        $result = WeatherSeverity::assess(70, 5, 82);

        $this->assertSame(75, $result['severity']);     // 43.75 + 15 + 16 = 74.75
        $this->assertSame('HIGH', $result['level']);
        $this->assertSame('Violent showers', $result['condition']);
    }

    public function test_band_boundaries(): void
    {
        $this->assertSame('LOW', WeatherSeverity::assess(39, 0, 0)['level']);      // 24
        $this->assertSame('MEDIUM', WeatherSeverity::assess(40, 0, 0)['level']);   // 25
        $this->assertSame('MEDIUM', WeatherSeverity::assess(79, 0, 0)['level']);   // 49
        $this->assertSame('HIGH', WeatherSeverity::assess(80, 0, 0)['level']);     // 50
    }

    public function test_values_are_clamped(): void
    {
        $this->assertSame(0, WeatherSeverity::assess(-5, -1, 0)['severity']);
        $this->assertSame(100, WeatherSeverity::assess(500, 99, 99)['severity']);
    }

    public function test_unknown_weather_codes_are_handled(): void
    {
        $result = WeatherSeverity::assess(0, 0, 1234);

        $this->assertSame('Unknown', $result['condition']);
        $this->assertSame(0, $result['severity']);
    }
}
