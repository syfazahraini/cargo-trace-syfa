<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** External API #2: Open-Meteo current weather. Informational only, never used for delay rules. */
class WeatherService
{
    private const CODES = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Rime fog', 51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Heavy drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow',
        80 => 'Rain showers', 81 => 'Heavy rain showers', 82 => 'Violent rain showers', 95 => 'Thunderstorm',
        96 => 'Thunderstorm with hail', 99 => 'Severe thunderstorm with hail',
    ];

    /** @return array{ok: bool, data: ?array<string, mixed>, error: ?string} */
    public function current(float $latitude, float $longitude): array
    {
        $params = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
        ];

        if ($key = config('services.weather.api_key')) {
            $params['apikey'] = $key;
        }

        try {
            $response = Http::timeout(config('services.weather.timeout'))
                ->acceptJson()
                ->get(rtrim(config('services.weather.base_url'), '/').'/forecast', $params);
        } catch (Throwable $e) {
            Log::warning('Weather request failed: '.$e->getMessage());

            return ['ok' => false, 'data' => null, 'error' => __('Weather service timed out or is unreachable. Please try again later.')];
        }

        if ($response->failed()) {
            return ['ok' => false, 'data' => null, 'error' => __('Weather service returned an error (HTTP :status).', ['status' => $response->status()])];
        }

        $current = $response->json('current');

        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return ['ok' => true, 'data' => null, 'error' => __('No weather data available for this position.')];
        }

        return [
            'ok' => true,
            'error' => null,
            'data' => [
                'temperature_c' => $current['temperature_2m'],
                'wind_kmh' => $current['wind_speed_10m'] ?? null,
                'precipitation_mm' => $current['precipitation'] ?? null,
                'description' => __(self::CODES[$current['weather_code'] ?? -1] ?? 'Unknown conditions'),
                'observed_at' => $current['time'] ?? null,
                'disclaimer' => __('Informational only. Weather is not used to predict or calculate delays.'),
            ],
        ];
    }
}
