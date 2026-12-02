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
     * Coordinates for Ujjain, Madhya Pradesh.
     */
    private const UJJAIN_LAT = 23.1765;

    private const UJJAIN_LON = 75.7885;

    /**
     * Get the current weather for Ujjain.
     *
     * @return array{temp: int, city: string, weather_code: int, is_day: int}
     */
    public function getUjjainWeather(): array
    {
        $cacheKey = 'weather_ujjain_current';

        try {
            return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function (): array {
                return $this->fetchFromApi();
            });
        } catch (Exception $e) {
            Log::warning('Failed to retrieve Ujjain weather: '.$e->getMessage());

            return $this->fallbackWeather();
        }
    }

    /**
     * Backward-compatible alias for fetching city weather.
     *
     * @return array{temp: int, city: string, weather_code: int, is_day: int}
     */
    public function getIndoreWeather(): array
    {
        return $this->getUjjainWeather();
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
                'latitude' => self::UJJAIN_LAT,
                'longitude' => self::UJJAIN_LON,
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
                    'city' => 'Ujjain',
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
            'city' => 'Ujjain',
            'weather_code' => 0,
            'is_day' => 1,
        ];
    }
}
