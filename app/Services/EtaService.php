<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Setting;
use App\Models\Shipment;

class EtaService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * @return array{low_max_hours: float, threshold_hours: float}
     */
    public function activeThresholds(): array
    {
        $saved = Setting::getMany(['delay_low_max_hours', 'delay_threshold_hours']);

        $lowMax = isset($saved['delay_low_max_hours']) && is_numeric($saved['delay_low_max_hours'])
            ? (float) $saved['delay_low_max_hours']
            : (float) config('cargotrace.delay.low_max_hours');

        $threshold = isset($saved['delay_threshold_hours']) && is_numeric($saved['delay_threshold_hours'])
            ? (float) $saved['delay_threshold_hours']
            : (float) config('cargotrace.delay.threshold_hours');

        return [
            'low_max_hours' => $lowMax,
            'threshold_hours' => max($lowMax, $threshold),
        ];
    }

    public function severityFor(float $delayHours): ?Severity
    {
        if ($delayHours <= 0) {
            return null;
        }

        ['low_max_hours' => $lowMax, 'threshold_hours' => $threshold] = $this->activeThresholds();

        if ($delayHours <= $lowMax) {
            return Severity::Low;
        }

        if ($delayHours <= $threshold) {
            return Severity::Medium;
        }

        return Severity::High;
    }

    public function calculate(Shipment $shipment): array
    {
        ['low_max_hours' => $lowMax, 'threshold_hours' => $threshold] = $this->activeThresholds();
        $expected = $shipment->expected_arrival_at;
        $delivered = $shipment->status === ShipmentStatus::Delivered;
        $compared = $delivered ? $shipment->actual_arrival_at : $shipment->estimated_arrival_at;

        $values = [
            'expected_arrival_at' => $expected?->toIso8601String(),
            'compared_with' => $delivered ? 'actual_arrival_at' : 'estimated_arrival_at',
            'compared_at' => $compared?->toIso8601String(),
            'low_max_hours' => $lowMax,
            'threshold_hours' => $threshold,
        ];

        if ($shipment->status === ShipmentStatus::Cancelled || $compared === null || $expected === null) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'severity' => null,
                'reason' => __('No arrival time to compare, so no delay is calculated.'),
                'values' => $values,
            ];
        }

        $hours = round(($compared->getTimestamp() - $expected->getTimestamp()) / 3600, 2);
        $severity = $this->severityFor($hours);

        if ($severity === null) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'severity' => null,
                'reason' => __('Arrival is on or before the expected arrival time.'),
                'values' => $values,
            ];
        }

        return [
            'is_delayed' => true,
            'delay_hours' => $hours,
            'severity' => $severity->value,
            'reason' => __(
                'Arrival is :hours hours later than expected. Severity :severity (LOW up to :low h, MEDIUM up to :threshold h, HIGH above).',
                [
                    'hours' => number_format($hours, 2, '.', ''),
                    'severity' => __($severity->value),
                    'low' => rtrim(rtrim(number_format($lowMax, 2, '.', ''), '0'), '.'),
                    'threshold' => rtrim(rtrim(number_format($threshold, 2, '.', ''), '0'), '.'),
                ]
            ),
            'values' => $values,
        ];
    }

    public function evaluate(Shipment $shipment): array
    {
        $result = $this->calculate($shipment);
        $previous = $shipment->delay_severity?->value;

        $shipment->is_delayed = $result['is_delayed'];
        $shipment->delay_hours = $result['delay_hours'];
        $shipment->delay_severity = $result['severity'];
        $shipment->save();

        if ($result['severity'] !== null && $result['severity'] !== $previous) {
            $recipients = collect([$shipment->customer])->merge($this->notifications->staff())->unique('id');

            $this->notifications->send(
                $recipients,
                'Delay detected',
                "Shipment {$shipment->shipment_number} is delayed by {$result['delay_hours']} hours ({$result['severity']}).",
                $shipment
            );
        }

        return $result;
    }
}
