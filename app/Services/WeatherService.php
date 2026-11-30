<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Cache duration in seconds (30 minutes).
     */
    private const CACHE_TTL_SECONDS = 1800;

    /**
     * Coordinates for Indore, Madhya Pradesh.
     */
    private const INDORE_LAT = 22.7196;

    private const INDORE_LON = 75.8577;

    /**
     * Get the current weather for Indore.
     *
     * @return array{temp: int, city: string, weather_code: int, is_day: int}
     */
    public function getIndoreWeather(): array
    {
        $cacheKey = 'weather_indore_current';

        try {
            return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function (): array {
                return $this->fetchFromApi();
            });
        } catch (Exception $e) {
            Log::warning('Failed to retrieve Indore weather: '.$e->getMessage());

            return $this->fallbackWeather();
        }
    }

    /**
     * Fetch current weather data from Open-Meteo API.
     *
     * @return array{temp: int, city: string, weather_code: int, is_day: int}
     */
    protected function fetchFromApi(): array
    {
        try {
            $response = Http::timeout(3)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => self::INDORE_LAT,
                'longitude' => self::INDORE_LON,
                'current' => 'temperature_2m,weather_code,is_day',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $temp = isset($data['current']['temperature_2m'])
                    ? (int) round($data['current']['temperature_2m'])
                    : 26;
                $code = (int) ($data['current']['weather_code'] ?? 0);
                $isDay = (int) ($data['current']['is_day'] ?? 1);

                return [
                    'temp' => $temp,
                    'city' => 'Indore',
                    'weather_code' => $code,
                    'is_day' => $isDay,
                ];
            }
        } catch (Exception $e) {
            Log::warning('Open-Meteo API call failed: '.$e->getMessage());
        }

        return $this->fallbackWeather();
    }

    /**
     * Fallback weather data if API is inaccessible.
     *
     * @return array{temp: int, city: string, weather_code: int, is_day: int}
     */
    protected function fallbackWeather(): array
    {
        return [
            'temp' => 26,
            'city' => 'Indore',
            'weather_code' => 0,
            'is_day' => 1,
        ];
    }
}
