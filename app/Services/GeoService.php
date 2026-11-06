<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeoService
{
    public function geocode(string $query): array
    {
        $key = 'geocode:'.md5(mb_strtolower(trim($query)));

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $response = Http::timeout(config('cargotrace.geocoding.timeout'))
                ->acceptJson()
                ->withHeaders(['User-Agent' => config('cargotrace.geocoding.user_agent')])
                ->get(config('cargotrace.geocoding.url'), [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => 5,
                ]);
        } catch (Throwable $e) {
            Log::warning('Geocoding request failed', ['error' => $e->getMessage()]);

            return $this->failure('Geocoding service timed out or is unreachable.');
        }

        if ($response->failed()) {
            Log::warning('Geocoding returned an error', ['status' => $response->status()]);

            return $this->failure('Geocoding service returned an error.');
        }

        $rows = $response->json();

        if (! is_array($rows) || $rows === []) {
            return ['ok' => true, 'status' => 200, 'message' => 'No results found.', 'data' => []];
        }

        $result = [
            'ok' => true,
            'status' => 200,
            'message' => null,
            'data' => collect($rows)->map(fn ($row) => [
                'name' => $row['display_name'] ?? 'Unknown place',
                'latitude' => (float) ($row['lat'] ?? 0),
                'longitude' => (float) ($row['lon'] ?? 0),
            ])->all(),
        ];

        Cache::put($key, $result, now()->addHour());

        return $result;
    }

    public function weather(float $latitude, float $longitude): array
    {
        $key = 'weather:'.round($latitude, 2).':'.round($longitude, 2);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $params = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
            'timezone' => 'UTC',
        ];

        if ($apiKey = config('cargotrace.weather.api_key')) {
            $params['apikey'] = $apiKey;
        }

        try {
            $response = Http::timeout(config('cargotrace.weather.timeout'))
                ->acceptJson()
                ->get(config('cargotrace.weather.url'), $params);
        } catch (Throwable $e) {
            Log::warning('Weather request failed', ['error' => $e->getMessage()]);

            return $this->failure('Weather service timed out or is unreachable.');
        }

        if ($response->failed()) {
            Log::warning('Weather returned an error', ['status' => $response->status()]);

            return $this->failure('Weather service returned an error.');
        }

        $current = $response->json('current');

        if (! is_array($current) || $current === []) {
            return ['ok' => true, 'status' => 200, 'message' => 'No weather data available for this position.', 'data' => null];
        }

        $result = [
            'ok' => true,
            'status' => 200,
            'message' => 'Weather is shown as context only and is not a delay prediction.',
            'data' => [
                'temperature_c' => $current['temperature_2m'] ?? null,
                'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                'precipitation_mm' => $current['precipitation'] ?? null,
                'condition' => $this->describe($current['weather_code'] ?? null),
                'observed_at' => $current['time'] ?? null,
            ],
        ];

        Cache::put($key, $result, now()->addMinutes(10));

        return $result;
    }

    private function failure(string $message): array
    {
        return ['ok' => false, 'status' => 503, 'message' => $message, 'data' => null];
    }

    private function describe(?int $code): string
    {
        return match (true) {
            $code === null => 'Unknown',
            $code === 0 => 'Clear sky',
            $code <= 3 => 'Partly cloudy',
            in_array($code, [45, 48], true) => 'Fog',
            $code >= 51 && $code <= 57 => 'Drizzle',
            $code >= 61 && $code <= 67 => 'Rain',
            $code >= 71 && $code <= 77 => 'Snow',
            $code >= 80 && $code <= 82 => 'Rain showers',
            $code >= 95 => 'Thunderstorm',
            default => 'Unknown',
        };
    }
}
