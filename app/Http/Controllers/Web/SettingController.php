<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\EtaService;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService,
        private readonly ExternalIntegrationService $externalService
    ) {
    }

    public function index(Request $request): View
    {
        $thresholds = $this->etaService->getThresholds();

        $apiTest = null;
        if ($request->boolean('test_apis')) {
            $apiTest = [
                'geocoding' => $this->externalService->geocode('Singapore Port'),
                'weather' => $this->externalService->getWeather(1.2644, 103.8220),
            ];
        }

        return view('settings.index', [
            'thresholds' => $thresholds,
            'platformName' => Setting::getValue('platform_name', 'SAMOSIR CARGO'),
            'supportEmail' => Setting::getValue('support_email', 'support@samosircargo.test'),
            'apiTest' => $apiTest,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'delay_low_max_hours' => ['required', 'numeric', 'min:1', 'max:72'],
            'delay_medium_max_hours' => ['required', 'numeric', 'gt:delay_low_max_hours', 'max:240'],
            'platform_name' => ['required', 'string', 'max:100'],
            'support_email' => ['required', 'email', 'max:150'],
        ]);

        $old = $this->etaService->getThresholds();

        Setting::setValue('delay_low_max_hours', $data['delay_low_max_hours']);
        Setting::setValue('delay_medium_max_hours', $data['delay_medium_max_hours']);
        Setting::setValue('platform_name', $data['platform_name']);
        Setting::setValue('support_email', $data['support_email']);

        // Re-evaluate active delayed or scheduled shipments under the updated threshold rules
        Shipment::where('status', '!=', Shipment::STATUS_DELIVERED)->each(function (Shipment $shipment): void {
            $this->etaService->applyEvaluation($shipment);
        });

        $this->auditLogService->log($request->user(), 'SETTINGS_UPDATED', 'Setting', null, $old, $data, $request);

        return redirect()->route('settings.index')->with('success', 'System thresholds and settings updated successfully.');
    }
}
