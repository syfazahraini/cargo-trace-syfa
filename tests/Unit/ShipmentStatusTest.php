<?php

namespace Tests\Unit;

use App\Enums\ShipmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public static function validTransitions(): array
    {
        return [
            'created to booked' => ['CREATED', 'BOOKED'],
            'booked to picked up' => ['BOOKED', 'PICKED_UP'],
            'picked up to in transit' => ['PICKED_UP', 'IN_TRANSIT'],
            'in transit to delivered' => ['IN_TRANSIT', 'DELIVERED'],
            'created to cancelled' => ['CREATED', 'CANCELLED'],
            'booked to cancelled' => ['BOOKED', 'CANCELLED'],
        ];
    }

    public static function invalidTransitions(): array
    {
        return [
            'skip booking' => ['CREATED', 'PICKED_UP'],
            'skip to delivered' => ['CREATED', 'DELIVERED'],
            'delivered back to created' => ['DELIVERED', 'CREATED'],
            'delivered to in transit' => ['DELIVERED', 'IN_TRANSIT'],
            'backwards' => ['IN_TRANSIT', 'BOOKED'],
            'cancel after pickup' => ['PICKED_UP', 'CANCELLED'],
            'cancelled to booked' => ['CANCELLED', 'BOOKED'],
        ];
    }

    #[DataProvider('validTransitions')]
    public function test_valid_transitions_are_allowed(string $from, string $to): void
    {
        $this->assertTrue(ShipmentStatus::from($from)->canTransitionTo(ShipmentStatus::from($to)));
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions_are_rejected(string $from, string $to): void
    {
        $this->assertFalse(ShipmentStatus::from($from)->canTransitionTo(ShipmentStatus::from($to)));
    }

    public function test_delivered_and_cancelled_are_terminal(): void
    {
        $this->assertTrue(ShipmentStatus::DELIVERED->isTerminal());
        $this->assertTrue(ShipmentStatus::CANCELLED->isTerminal());
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->isTerminal());
    }
}
