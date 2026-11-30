<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Support\Label;

/**
 * Deterministic ETA / delay rules (no AI, no randomness):
 *  - if the estimated arrival (or actual delivery time) is later than the expected arrival => delayed
 *  - severity: 0..low_max h = LOW, >low_max..medium_max h = MEDIUM, > medium_max h = HIGH
 *  - the group threshold marks delays that must raise an alert
 */
class EtaService
{
    public function __construct(private readonly DelaySettings $settings) {}

    public function severityFor(float $hours, ?array $cfg = null): ?Severity
    {
        $cfg ??= $this->settings->get();

        if ($hours <= 0) {
            return null;
        }
        if ($hours <= $cfg['low_max']) {
            return Severity::LOW;
        }
        if ($hours <= $cfg['medium_max']) {
            return Severity::MEDIUM;
        }

        return Severity::HIGH;
    }

    /**
     * @return array{is_delayed: bool, delay_hours: float, severity: ?Severity, threshold_breached: bool, reason: string, thresholds: array<string, float>}
     */
    public function evaluate(Shipment $shipment): array
    {
        $cfg = $this->settings->get();

        if ($shipment->status === ShipmentStatus::CANCELLED) {
            return $this->result(false, 0.0, null, false, __('Shipment is cancelled, no delay is evaluated.'), $cfg);
        }

        $expected = $shipment->expected_arrival_at;
        $actual = $shipment->status === ShipmentStatus::DELIVERED
            ? ($shipment->delivered_at ?? $shipment->estimated_arrival_at ?? $expected)
            : ($shipment->estimated_arrival_at ?? $expected);

        // Optional rule: not delivered yet and the expected arrival has already passed => at least "now - expected" late.
        if (($cfg['auto_overdue'] ?? false) && $shipment->status !== ShipmentStatus::DELIVERED && $actual->lt(now())) {
            $actual = now();
        }

        $hours = round(($actual->getTimestamp() - $expected->getTimestamp()) / 3600, 2);

        if ($hours <= 0) {
            return $this->result(false, 0.0, null, false, __('On time: estimated/actual arrival :actual is not later than expected arrival :expected.', [
                'actual' => $actual->format('Y-m-d H:i'), 'expected' => $expected->format('Y-m-d H:i'),
            ]), $cfg);
        }

        $severity = $this->severityFor($hours, $cfg);
        $breached = $hours >= $cfg['threshold'];

        return $this->result(true, $hours, $severity, $breached, __('Delayed: estimated/actual arrival :actual is :hours h later than expected arrival :expected. Severity :severity (LOW <= :low h, MEDIUM <= :medium h, HIGH above). Group threshold :threshold h :state.', [
            'actual' => $actual->format('Y-m-d H:i'),
            'hours' => $this->fmt($hours),
            'expected' => $expected->format('Y-m-d H:i'),
            'severity' => Label::of($severity),
            'low' => $this->fmt($cfg['low_max']),
            'medium' => $this->fmt($cfg['medium_max']),
            'threshold' => $this->fmt($cfg['threshold']),
            'state' => $breached ? __('reached') : __('not reached'),
        ]), $cfg);
    }

    /** Evaluate and persist the delay state on the shipment. */
    public function apply(Shipment $shipment): array
    {
        $result = $this->evaluate($shipment);

        $shipment->forceFill([
            'is_delayed' => $result['is_delayed'],
            'delay_hours' => $result['delay_hours'],
            'delay_severity' => $result['severity'],
        ])->save();

        return $result;
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    private function result(bool $delayed, float $hours, ?Severity $severity, bool $breached, string $reason, array $cfg): array
    {
        return [
            'is_delayed' => $delayed,
            'delay_hours' => $hours,
            'severity' => $severity,
            'threshold_breached' => $breached,
            'reason' => $reason,
            'thresholds' => $cfg,
        ];
    }
}
