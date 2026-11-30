<?php

namespace Tests\Feature;

use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class RefreshDelaysAndEmailTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    private function overdueShipment(string $status = 'IN_TRANSIT')
    {
        $expected = now()->subDays(3)->startOfMinute();

        return $this->makeShipment([
            'status' => $status,
            'expected_departure_at' => now()->subDays(20),
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected,
        ]);
    }

    public function test_overdue_shipment_is_not_flagged_by_default(): void
    {
        $shipment = $this->overdueShipment();

        $this->artisan('shipments:refresh-delays')->assertSuccessful();

        $this->assertFalse($shipment->fresh()->is_delayed);
    }

    public function test_overdue_shipment_is_flagged_when_auto_overdue_is_enabled(): void
    {
        config(['cargotrace.delay.auto_overdue' => true]);
        $overdue = $this->overdueShipment();
        $delivered = $this->overdueShipment('DELIVERED');

        $this->artisan('shipments:refresh-delays')->assertSuccessful();

        $this->assertTrue($overdue->fresh()->is_delayed);
        $this->assertGreaterThanOrEqual(71, $overdue->fresh()->delay_hours);
        $this->assertFalse($delivered->fresh()->is_delayed, 'Delivered shipments are not re-evaluated');
        $this->assertDatabaseHas('notifications', ['shipment_id' => $overdue->id]);
    }

    public function test_notifications_are_e_mailed_only_when_enabled(): void
    {
        config(['mail.default' => 'array']);
        $shipment = $this->makeShipment();
        $transport = fn () => Mail::mailer('array')->getSymfonyTransport();

        config(['cargotrace.email_notifications' => false]);
        app(NotificationService::class)->notifyCustomer($shipment, 'STATUS', 'Title', 'Message');
        $this->assertCount(0, $transport()->messages());

        config(['cargotrace.email_notifications' => true]);
        app(NotificationService::class)->notifyCustomer($shipment, 'STATUS', 'Title', 'Message');
        $this->assertCount(1, $transport()->messages());
    }
}
