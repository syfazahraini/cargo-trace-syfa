<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ExternalApiTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    // ---------------- Geocoding (OpenStreetMap Nominatim) ----------------

    public function test_geocoding_returns_coordinates(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            ['display_name' => 'Jakarta, Indonesia', 'lat' => '-6.2', 'lon' => '106.8'],
        ], 200)]);
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/geocode?q=Jakarta')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jakarta, Indonesia')
            ->assertJsonPath('data.0.latitude', -6.2)
            ->assertJsonPath('data.0.longitude', 106.8);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'q=Jakarta') && $request->hasHeader('User-Agent'));
    }

    public function test_geocoding_handles_empty_results(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([], 200)]);
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/geocode?q=Nowhereville')
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('message', 'No results found for this query.');
    }

    public function test_geocoding_handles_server_errors(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('boom', 500)]);
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/geocode?q=Jakarta')->assertStatus(503)->assertJsonPath('message', 'Geocoding service returned an error (HTTP 500).');
    }

    public function test_geocoding_handles_timeouts(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/geocode?q=Jakarta')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_geocoding_requires_a_query_and_staff_access(): void
    {
        Sanctum::actingAs($this->admin());
        $this->getJson('/api/geocode')->assertUnprocessable()->assertJsonValidationErrors('q');

        Sanctum::actingAs($this->customer());
        $this->getJson('/api/geocode?q=Jakarta')->assertForbidden();
    }

    // ---------------- Weather (Open-Meteo) ----------------

    public function test_weather_for_a_shipment_position(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['time' => '2026-11-10T10:00', 'temperature_2m' => 28.4, 'wind_speed_10m' => 14.2, 'precipitation' => 0.2, 'weather_code' => 61],
        ], 200)]);
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->getJson("/api/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonPath('data.temperature_c', 28.4)
            ->assertJsonPath('data.description', 'Light rain')
            ->assertJsonStructure(['data' => ['disclaimer'], 'position' => ['latitude', 'longitude']]);
    }

    public function test_weather_without_data_does_not_break(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['unexpected' => true], 200)]);
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->getJson("/api/shipments/{$shipment->id}/weather")
            ->assertOk()->assertJsonPath('data', null)->assertJsonPath('message', 'No weather data available for this position.');
    }

    public function test_weather_failure_is_reported_as_service_unavailable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertStatus(503);
    }

    public function test_weather_respects_shipment_authorization(): void
    {
        Http::fake();
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->customer());

        $this->getJson("/api/shipments/{$shipment->id}/weather")->assertForbidden();
        Http::assertNothingSent();
    }
}
