<?php

namespace Tests\Feature;

use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class LocationPickerTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_admin_sees_the_map_search_and_form_and_operator_sees_only_the_map(): void
    {
        Location::factory()->create(['name' => 'Port of Test']);

        $this->actingAs($this->admin())->get('/locations')->assertOk()
            ->assertSee('id="locMap"', false)->assertSee('id="locSearch"', false)->assertSee('id="locForm"', false)
            ->assertSee('Add a new location')->assertSee('Port of Test');

        $this->actingAs($this->operator())->get('/locations')->assertOk()
            ->assertSee('id="locMap"', false)->assertDontSee('id="locSearch"', false)->assertSee('Map of all locations');
    }

    public function test_reverse_geocoding_fills_in_name_city_country_and_type(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            'lat' => '3.78', 'lon' => '98.70', 'display_name' => 'Belawan, Medan, Indonesia', 'name' => 'Belawan',
            'category' => 'harbour', 'type' => 'port', 'address' => ['city' => 'Medan', 'country' => 'Indonesia'],
        ], 200)]);

        $this->actingAs($this->admin())->getJson('/ajax/reverse-geocode?lat=3.78&lng=98.70')
            ->assertOk()
            ->assertJsonPath('data.short_name', 'Belawan')
            ->assertJsonPath('data.city', 'Medan')
            ->assertJsonPath('data.country', 'Indonesia')
            ->assertJsonPath('data.type', 'PORT');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/reverse') && $request->hasHeader('User-Agent'));
    }

    public function test_reverse_geocoding_api_validates_and_is_staff_only(): void
    {
        Sanctum::actingAs($this->admin());
        $this->getJson('/api/geocode/reverse')->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng']);
        $this->getJson('/api/geocode/reverse?lat=99&lng=0')->assertUnprocessable()->assertJsonValidationErrors('lat');

        Sanctum::actingAs($this->customer());
        $this->getJson('/api/geocode/reverse?lat=1&lng=1')->assertForbidden();
    }

    public function test_reverse_geocoding_handles_an_empty_result(): void
    {
        Sanctum::actingAs($this->admin());
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response(['error' => 'Unable to geocode'], 200)]);

        $this->getJson('/api/geocode/reverse?lat=0&lng=0')->assertOk()->assertJsonPath('data', null)
            ->assertJsonPath('message', 'No results found for this query.');
    }

    public function test_reverse_geocoding_reports_a_service_error(): void
    {
        Sanctum::actingAs($this->admin());
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('boom', 500)]);

        $this->getJson('/api/geocode/reverse?lat=1&lng=1')->assertStatus(503)
            ->assertJsonPath('message', 'Geocoding service returned an error (HTTP 500).');
    }

    public function test_reverse_geocoding_reports_a_timeout(): void
    {
        Sanctum::actingAs($this->admin());
        Http::fake(['nominatim.openstreetmap.org/*' => fn () => throw new ConnectionException('timeout')]);

        $this->getJson('/api/geocode/reverse?lat=1&lng=1')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_search_results_include_the_fields_that_fill_the_form(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([[
            'display_name' => 'Changi Airport, Singapore', 'lat' => '1.36', 'lon' => '103.99', 'name' => 'Changi Airport',
            'category' => 'aeroway', 'type' => 'aerodrome', 'address' => ['city' => 'Singapore', 'country' => 'Singapore'],
        ]], 200)]);

        $this->actingAs($this->admin())->getJson('/ajax/geocode?q=Changi')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'AIRPORT')
            ->assertJsonPath('data.0.short_name', 'Changi Airport')
            ->assertJsonPath('data.0.country', 'Singapore')
            ->assertJsonPath('data.0.latitude', 1.36);
    }

    public function test_a_location_picked_on_the_map_can_be_saved(): void
    {
        $this->actingAs($this->admin())->post('/locations', [
            'name' => 'Belawan', 'type' => 'PORT', 'city' => 'Medan', 'country' => 'Indonesia',
            'latitude' => '3.780000', 'longitude' => '98.700000',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('locations', ['name' => 'Belawan', 'type' => 'PORT', 'country' => 'Indonesia']);
    }
}
