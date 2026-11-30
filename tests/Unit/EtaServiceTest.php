<?php

namespace Tests\Unit;

use App\Enums\Severity;
use App\Models\Setting;
use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    private function shipmentLate(float $hours, string $status = 'IN_TRANSIT', array $extra = []): Shipment
    {
        $expected = now()->addDays(5)->startOfMinute();

        return Shipment::factory()->create(array_merge([
            'status' => $status,
            'expected_departure_at' => now()->subDays(5),
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addMinutes((int) round($hours * 60)),
        ], $extra));
    }

    public function test_shipment_is_on_time_when_eta_equals_expected(): void
    {
        $result = app(EtaService::class)->evaluate($this->shipmentLate(0));

        $this->assertFalse($result['is_delayed']);
        $this->assertNull($result['severity']);
        $this->assertSame(0.0, $result['delay_hours']);
    }

    public function test_early_eta_is_not_a_delay(): void
    {
        $result = app(EtaService::class)->evaluate($this->shipmentLate(-3));

        $this->assertFalse($result['is_delayed']);
    }

    public function test_severity_bands_follow_the_rule(): void
    {
        $eta = app(EtaService::class);

        $this->assertSame(Severity::LOW, $eta->evaluate($this->shipmentLate(0.5))['severity']);
        $this->assertSame(Severity::LOW, $eta->evaluate($this->shipmentLate(6))['severity']);
        $this->assertSame(Severity::MEDIUM, $eta->evaluate($this->shipmentLate(6.5))['severity']);
        $this->assertSame(Severity::MEDIUM, $eta->evaluate($this->shipmentLate(24))['severity']);
        $this->assertSame(Severity::HIGH, $eta->evaluate($this->shipmentLate(24.5))['severity']);
        $this->assertSame(Severity::HIGH, $eta->evaluate($this->shipmentLate(72))['severity']);
    }

    public function test_group_threshold_flags_alerts(): void
    {
        $eta = app(EtaService::class);

        $this->assertFalse($eta->evaluate($this->shipmentLate(11))['threshold_breached']);
        $this->assertTrue($eta->evaluate($this->shipmentLate(12))['threshold_breached']);
    }

    public function test_thresholds_follow_the_configured_values(): void
    {
        config(['cargotrace.delay.low_max_hours' => 2, 'cargotrace.delay.medium_max_hours' => 4, 'cargotrace.delay.threshold_hours' => 3]);

        $eta = app(EtaService::class);

        $this->assertSame(Severity::MEDIUM, $eta->evaluate($this->shipmentLate(3))['severity']);
        $this->assertSame(Severity::HIGH, $eta->evaluate($this->shipmentLate(5))['severity']);
        $this->assertTrue($eta->evaluate($this->shipmentLate(3))['threshold_breached']);
    }

    public function test_delivered_shipment_uses_actual_delivery_time(): void
    {
        $expected = now()->subDays(2)->startOfMinute();
        $shipment = Shipment::factory()->create([
            'status' => 'DELIVERED',
            'expected_departure_at' => now()->subDays(20),
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected,
            'delivered_at' => $expected->copy()->addHours(30),
        ]);

        $result = app(EtaService::class)->evaluate($shipment);

        $this->assertTrue($result['is_delayed']);
        $this->assertSame(Severity::HIGH, $result['severity']);
        $this->assertEquals(30.0, $result['delay_hours']);
    }

    public function test_cancelled_shipments_are_never_delayed(): void
    {
        $result = app(EtaService::class)->evaluate($this->shipmentLate(50, 'CANCELLED'));

        $this->assertFalse($result['is_delayed']);
    }

    public function test_apply_persists_the_delay_state(): void
    {
        $shipment = $this->shipmentLate(10);
        app(EtaService::class)->apply($shipment);
        $shipment->refresh();

        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(Severity::MEDIUM, $shipment->delay_severity);
        $this->assertEquals(10.0, $shipment->delay_hours);
    }
}
