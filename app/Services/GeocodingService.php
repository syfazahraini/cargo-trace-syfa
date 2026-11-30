<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** External API #1: OpenStreetMap Nominatim geocoding. Never throws; always returns a result array. */
class GeocodingService
{
    /** @return array{ok: bool, results: array<int, array<string, mixed>>, error: ?string} */
    public function search(string $query): array
    {
        try {
            $response = Http::timeout(config('services.geocoding.timeout'))
                ->withHeaders(['User-Agent' => config('services.geocoding.user_agent')])
                ->acceptJson()
                ->get(rtrim(config('services.geocoding.base_url'), '/').'/search', [
                    'q' => $query, 'format' => 'jsonv2', 'limit' => 5, 'addressdetails' => 1,
                ]);
        } catch (Throwable $e) {
            Log::warning('Geocoding request failed: '.$e->getMessage());

            return ['ok' => false, 'results' => [], 'error' => __('Geocoding service timed out or is unreachable. Please try again later.')];
        }

        if ($response->failed()) {
            return ['ok' => false, 'results' => [], 'error' => __('Geocoding service returned an error (HTTP :status).', ['status' => $response->status()])];
        }

        $data = $response->json();

        if (! is_array($data) || $data === []) {
            return ['ok' => true, 'results' => [], 'error' => null];
        }

        $results = [];
        foreach ($data as $row) {
            if (isset($row['lat'], $row['lon'])) {
                $results[] = [
                    'name' => $row['display_name'] ?? $query,
                    'latitude' => (float) $row['lat'],
                    'longitude' => (float) $row['lon'],
                ] + $this->describe($row, $query);
            }
        }

        return ['ok' => true, 'results' => $results, 'error' => null];
    }

    /**
     * Reverse geocoding: what is at this point on the map? Used by the location picker (click on the map).
     *
     * @return array{ok: bool, result: ?array<string, mixed>, error: ?string}
     */
    public function reverse(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout(config('services.geocoding.timeout'))
                ->withHeaders(['User-Agent' => config('services.geocoding.user_agent')])
                ->acceptJson()
                ->get(rtrim(config('services.geocoding.base_url'), '/').'/reverse', [
                    'lat' => $latitude, 'lon' => $longitude, 'format' => 'jsonv2', 'zoom' => 10, 'addressdetails' => 1,
                ]);
        } catch (Throwable $e) {
            Log::warning('Reverse geocoding request failed: '.$e->getMessage());

            return ['ok' => false, 'result' => null, 'error' => __('Geocoding service timed out or is unreachable. Please try again later.')];
        }

        if ($response->failed()) {
            return ['ok' => false, 'result' => null, 'error' => __('Geocoding service returned an error (HTTP :status).', ['status' => $response->status()])];
        }

        $row = $response->json();

        if (! is_array($row) || isset($row['error']) || ! isset($row['lat'], $row['lon'])) {
            return ['ok' => true, 'result' => null, 'error' => null];
        }

        return ['ok' => true, 'error' => null, 'result' => [
            'name' => $row['display_name'] ?? '',
            'latitude' => (float) $row['lat'],
            'longitude' => (float) $row['lon'],
        ] + $this->describe($row)];
    }

    /**
     * Extra fields that fill the "add location" form automatically.
     *
     * @param  array<string, mixed>  $row
     * @return array{short_name: string, city: ?string, country: ?string, type: string}
     */
    private function describe(array $row, string $fallback = ''): array
    {
        $address = is_array($row['address'] ?? null) ? $row['address'] : [];
        $city = $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality']
            ?? $address['county'] ?? $address['state'] ?? null;
        $short = $row['name'] ?? null;

        if (! is_string($short) || $short === '') {
            $short = trim(explode(',', (string) ($row['display_name'] ?? $fallback))[0]);
        }

        return [
            'short_name' => $short,
            'city' => $city,
            'country' => $address['country'] ?? null,
            'type' => $this->locationType($row),
        ];
    }

    /** Guess PORT / AIRPORT / WAREHOUSE / CITY from the OpenStreetMap category and type. */
    private function locationType(array $row): string
    {
        $kind = strtolower(((string) ($row['category'] ?? $row['class'] ?? '')).' '.((string) ($row['type'] ?? '')));

        return match (true) {
            (bool) preg_match('/aerodrome|airport|aeroway/', $kind) => 'AIRPORT',
            (bool) preg_match('/\b(harbou?r|port|marina|ferry_terminal)\b/', $kind) => 'PORT',
            (bool) preg_match('/warehouse|industrial|logistics/', $kind) => 'WAREHOUSE',
            default => 'CITY',
        };
    }
}
