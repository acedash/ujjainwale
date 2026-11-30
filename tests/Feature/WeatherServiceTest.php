<?php

namespace Tests\Feature;

use App\Services\WeatherService;
use App\View\Components\Masthead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('weather_indore_current');
    }

    public function test_it_fetches_and_caches_indore_weather(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 27.6,
                    'weather_code' => 1,
                    'is_day' => 1,
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $weather = $service->getIndoreWeather();

        $this->assertSame(28, $weather['temp']);
        $this->assertSame('Indore', $weather['city']);
        $this->assertSame(1, $weather['weather_code']);
        $this->assertTrue(Cache::has('weather_indore_current'));
    }

    public function test_it_falls_back_gracefully_when_weather_api_fails(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response(null, 500),
        ]);

        $service = new WeatherService;
        $weather = $service->getIndoreWeather();

        $this->assertSame('Indore', $weather['city']);
        $this->assertIsInt($weather['temp']);
        $this->assertSame(26, $weather['temp']);
    }

    public function test_masthead_component_includes_indore_weather(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 25.0,
                    'weather_code' => 0,
                    'is_day' => 1,
                ],
            ], 200),
        ]);

        $component = new Masthead;

        $this->assertSame(25, $component->weather['temp']);
        $this->assertSame('Indore', $component->weather['city']);

        $view = $this->component(Masthead::class);
        $view->assertSee('25°C Indore');
    }
}
