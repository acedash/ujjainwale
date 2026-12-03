<?php

namespace Tests\Feature;

use App\Models\Category;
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
        Cache::forget('weather_ujjain_current');
    }

    public function test_it_fetches_and_caches_ujjain_weather(): void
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
        $weather = $service->getUjjainWeather();

        $this->assertSame(28, $weather['temp']);
        $this->assertSame('Ujjain', $weather['city']);
        $this->assertSame(1, $weather['weather_code']);
        $this->assertTrue(Cache::has('weather_ujjain_current'));

        Http::assertSent(function ($request): bool {
            return (float) ($request->data()['latitude'] ?? 0) === 23.1765
                && (float) ($request->data()['longitude'] ?? 0) === 75.7885;
        });
    }

    public function test_it_falls_back_gracefully_when_weather_api_fails(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response(null, 500),
        ]);

        $service = new WeatherService;
        $weather = $service->getUjjainWeather();

        $this->assertSame('Ujjain', $weather['city']);
        $this->assertIsInt($weather['temp']);
        $this->assertSame(26, $weather['temp']);
    }

    public function test_masthead_component_includes_ujjain_weather(): void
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
        $this->assertSame('Ujjain', $component->weather['city']);

        $view = $this->component(Masthead::class);
        $view->assertSee('25°C Ujjain');
    }

    public function test_masthead_news_dropdown_deduplicates_categories_and_excludes_invalid_slugs(): void
    {
        // Create duplicate category
        Category::create([
            'name' => 'अपराध एवं सुरक्षा',
            'slug' => 'apradh-dup',
            'type' => 'news',
        ]);

        // Create invalid RSS category
        Category::create([
            'name' => 'MADHYA-PRADESH/UJJAIN',
            'slug' => 'madhya-pradesh-ujjain',
            'type' => 'news',
        ]);

        $component = new Masthead;
        $names = $component->newsCategories->pluck('name')->all();

        // Ensure no duplicates in names
        $this->assertSame(count($names), count(array_unique($names)));

        // Ensure invalid RSS paths are excluded
        $this->assertNotContains('MADHYA-PRADESH/UJJAIN', $names);

        // Ensure primary ujjain news is first if present
        if (in_array('उज्जैन समाचार', $names, true)) {
            $this->assertSame('उज्जैन समाचार', $names[0]);
        }
    }

    public function test_masthead_cached_categories_remain_valid_with_serializable_classes_disabled(): void
    {
        $category = Category::create([
            'name' => 'उज्जैन समाचार',
            'slug' => 'ujjain-news-cache-test',
            'type' => 'news',
        ]);

        $serialized = serialize([$category->only(['id', 'name', 'slug'])]);
        $unserialized = unserialize($serialized, ['allowed_classes' => false]);
        $hydrated = Category::hydrate(is_array($unserialized) ? $unserialized : [])->toBase();

        $this->assertCount(1, $hydrated);
        $this->assertInstanceOf(Category::class, $hydrated->first());
        $this->assertSame('उज्जैन समाचार', $hydrated->first()->name);
    }
}
