<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Models\Shipment;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_on_time_shipment_is_not_marked_delayed(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $shipment = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->subHours(2),
        ]);

        $etaService = app(EtaService::class);
        $result = $etaService->evaluate($shipment);

        $this->assertFalse($result['is_delayed']);
        $this->assertSame(0.0, $result['delay_hours']);
        $this->assertNull($result['delay_severity']);
    }

    public function test_default_delay_severity_rules_low_medium_high(): void
    {
        $expected = Carbon::parse('2026-12-01 12:00:00');
        $etaService = app(EtaService::class);

        // 4 hours -> LOW (0-6h)
        $lowShipment = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(4),
        ]);
        $lowResult = $etaService->evaluate($lowShipment);
        $this->assertTrue($lowResult['is_delayed']);
        $this->assertSame(4.0, $lowResult['delay_hours']);
        $this->assertSame(Shipment::DELAY_LOW, $lowResult['delay_severity']);

        // 14 hours -> MEDIUM (>6-24h)
        $mediumShipment = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(14),
        ]);
        $mediumResult = $etaService->evaluate($mediumShipment);
        $this->assertTrue($mediumResult['is_delayed']);
        $this->assertSame(14.0, $mediumResult['delay_hours']);
        $this->assertSame(Shipment::DELAY_MEDIUM, $mediumResult['delay_severity']);

        // 30 hours -> HIGH (>24h)
        $highShipment = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(30),
        ]);
        $highResult = $etaService->evaluate($highShipment);
        $this->assertTrue($highResult['is_delayed']);
        $this->assertSame(30.0, $highResult['delay_hours']);
        $this->assertSame(Shipment::DELAY_HIGH, $highResult['delay_severity']);
    }

    public function test_configurable_delay_thresholds_override_defaults(): void
    {
        Setting::setValue('delay_low_max_hours', 12);
        Setting::setValue('delay_medium_max_hours', 18);

        $expected = Carbon::parse('2026-12-01 12:00:00');
        $etaService = app(EtaService::class);

        $shipment10h = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(10),
        ]);
        $this->assertSame(Shipment::DELAY_LOW, $etaService->evaluate($shipment10h)['delay_severity']);

        $shipment15h = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(15),
        ]);
        $this->assertSame(Shipment::DELAY_MEDIUM, $etaService->evaluate($shipment15h)['delay_severity']);

        $shipment20h = new Shipment([
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(20),
        ]);
        $this->assertSame(Shipment::DELAY_HIGH, $etaService->evaluate($shipment20h)['delay_severity']);
    }
}
