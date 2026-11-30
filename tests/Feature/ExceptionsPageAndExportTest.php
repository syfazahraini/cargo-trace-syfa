<?php

namespace Tests\Feature;

use App\Models\ShipmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ExceptionsPageAndExportTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    private function raise($shipment, string $severity = 'MEDIUM', string $type = 'CUSTOMS_HOLD'): ShipmentException
    {
        return ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => $type,
            'severity' => $severity,
            'status' => 'OPEN',
            'description' => 'Test exception',
            'detected_at' => now(),
        ]);
    }

    public function test_customer_sees_only_exceptions_of_own_shipments(): void
    {
        $customer = $this->customer();
        $mine = $this->makeShipment(['customer_id' => $customer->id, 'shipment_number' => 'CT-2026-11111']);
        $theirs = $this->makeShipment(['shipment_number' => 'CT-2026-22222']);
        $this->raise($mine);
        $this->raise($theirs);

        $this->actingAs($customer)->get('/exceptions')
            ->assertOk()->assertSee('CT-2026-11111')->assertDontSee('CT-2026-22222');

        $this->actingAs($this->admin())->get('/exceptions')
            ->assertOk()->assertSee('CT-2026-11111')->assertSee('CT-2026-22222');
    }

    public function test_exceptions_can_be_filtered_by_severity_and_shipment_number(): void
    {
        $a = $this->makeShipment(['shipment_number' => 'CT-2026-33333']);
        $b = $this->makeShipment(['shipment_number' => 'CT-2026-44444']);
        $this->raise($a, 'HIGH');
        $this->raise($b, 'LOW');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/exceptions?severity=HIGH')->assertSee('CT-2026-33333')->assertDontSee('CT-2026-44444');
        $this->actingAs($admin)->get('/exceptions?q=44444')->assertSee('CT-2026-44444')->assertDontSee('CT-2026-33333');
    }

    public function test_csv_export_respects_visibility_and_filters(): void
    {
        $customer = $this->customer();
        $this->makeShipment(['customer_id' => $customer->id, 'shipment_number' => 'CT-2026-55555']);
        $this->makeShipment(['shipment_number' => 'CT-2026-66666', 'status' => 'DELIVERED']);

        $response = $this->actingAs($this->admin())->get('/shipments/export');
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Shipment number', $csv);
        $this->assertStringContainsString('CT-2026-55555', $csv);
        $this->assertStringContainsString('CT-2026-66666', $csv);

        $csv = $this->actingAs($customer)->get('/shipments/export')->streamedContent();
        $this->assertStringContainsString('CT-2026-55555', $csv);
        $this->assertStringNotContainsString('CT-2026-66666', $csv);
    }

    public function test_csv_export_neutralises_spreadsheet_formulas(): void
    {
        $this->makeShipment(['cargo_type' => '=HYPERLINK("http://evil")']);

        $csv = $this->actingAs($this->admin())->get('/shipments/export')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
