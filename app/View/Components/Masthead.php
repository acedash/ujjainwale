<?php

namespace App\View\Components;

use App\Services\WeatherService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Masthead extends Component
{
    /**
     * Weather information for the navbar.
     *
     * @var array{temp: int, city: string, weather_code: int, is_day: int}
     */
    public array $weather;

    /**
     * Create a new component instance.
     */
    public function __construct(?WeatherService $weatherService = null)
    {
        $weatherService ??= app(WeatherService::class);
        $this->weather = $weatherService->getIndoreWeather();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.masthead', [
            'weather' => $this->weather,
        ]);
    }
}
