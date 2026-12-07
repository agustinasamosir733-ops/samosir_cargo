<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Resolve configurable delay thresholds in hours.
     *
     * @return array{low_max_hours: float, medium_max_hours: float}
     */
    public function getThresholds(): array
    {
        $configLow = (float) config('cargotrace.delay_thresholds.low_max_hours', 6);
        $configMedium = (float) config('cargotrace.delay_thresholds.medium_max_hours', 24);

        $dbLow = Setting::getValue('delay_low_max_hours');
        $dbMedium = Setting::getValue('delay_medium_max_hours');

        $lowMax = $dbLow !== null ? (float) $dbLow : $configLow;
        $mediumMax = $dbMedium !== null ? (float) $dbMedium : $configMedium;

        if ($mediumMax <= $lowMax) {
            $mediumMax = $lowMax + 18;
        }

        return [
            'low_max_hours' => $lowMax,
            'medium_max_hours' => $mediumMax,
        ];
    }

    /**
     * Evaluate deterministic delay status and severity by comparing ETA/actual arrival with expected arrival.
     *
     * @return array{
     *     is_delayed: bool,
     *     delay_hours: float,
     *     delay_severity: ?string,
     *     delay_reason: ?string,
     *     thresholds: array{low_max_hours: float, medium_max_hours: float},
     *     rule_explanation: string
     * }
     */
    public function evaluate(
        Shipment $shipment,
        ?Carbon $comparisonArrival = null,
        ?string $reason = null
    ): array {
        $thresholds = $this->getThresholds();
        $expectedArrival = $shipment->expected_arrival ? Carbon::parse($shipment->expected_arrival) : null;

        $targetArrival = $comparisonArrival
            ?? ($shipment->actual_arrival ? Carbon::parse($shipment->actual_arrival) : null)
            ?? ($shipment->estimated_arrival ? Carbon::parse($shipment->estimated_arrival) : null)
            ?? $expectedArrival;

        if (! $expectedArrival || ! $targetArrival || ! $targetArrival->greaterThan($expectedArrival)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => null,
                'delay_reason' => null,
                'thresholds' => $thresholds,
                'rule_explanation' => 'On schedule (ETA is on or before Expected Arrival).',
            ];
        }

        $delayHours = round($expectedArrival->diffInMinutes($targetArrival) / 60, 2);

        if ($delayHours <= $thresholds['low_max_hours']) {
            $severity = Shipment::DELAY_LOW;
            $ruleText = sprintf('Delay of %.2fh falls within 0–%gh threshold (LOW).', $delayHours, $thresholds['low_max_hours']);
        } elseif ($delayHours <= $thresholds['medium_max_hours']) {
            $severity = Shipment::DELAY_MEDIUM;
            $ruleText = sprintf(
                'Delay of %.2fh falls within >%g–%gh threshold (MEDIUM).',
                $delayHours,
                $thresholds['low_max_hours'],
                $thresholds['medium_max_hours']
            );
        } else {
            $severity = Shipment::DELAY_HIGH;
            $ruleText = sprintf('Delay of %.2fh exceeds %gh threshold (HIGH).', $delayHours, $thresholds['medium_max_hours']);
        }

        return [
            'is_delayed' => true,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'delay_reason' => $reason ?? $shipment->delay_reason ?? 'Estimated arrival exceeds expected arrival schedule.',
            'thresholds' => $thresholds,
            'rule_explanation' => $ruleText,
        ];
    }

    public function applyEvaluation(
        Shipment $shipment,
        ?Carbon $comparisonArrival = null,
        ?string $reason = null
    ): array {
        $evaluation = $this->evaluate($shipment, $comparisonArrival, $reason);

        $shipment->is_delayed = $evaluation['is_delayed'];
        $shipment->delay_hours = $evaluation['delay_hours'];
        $shipment->delay_severity = $evaluation['delay_severity'];
        $shipment->delay_reason = $evaluation['is_delayed'] ? $evaluation['delay_reason'] : null;
        $shipment->save();

        return $evaluation;
    }
}
