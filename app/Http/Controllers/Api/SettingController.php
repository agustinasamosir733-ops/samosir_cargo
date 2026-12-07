<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    /** GET /api/settings */
    public function index(): JsonResponse
    {
        $settings = Setting::query()->orderBy('key')->get();

        return response()->json(['data' => $settings], 200);
    }

    /** GET /api/settings/{key} */
    public function show(string $key): JsonResponse
    {
        $setting = Setting::query()->where('key', $key)->first();

        if (! $setting) {
            return response()->json(['message' => "Setting '{$key}' not found."], 404);
        }

        return response()->json(['data' => $setting], 200);
    }

    /** PUT /api/settings/{key} — upsert a setting value */
    public function update(Request $request, string $key): JsonResponse
    {
        $data = $request->validate([
            'value'       => ['required', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $old     = Setting::getValue($key);
        $setting = Setting::setValue($key, $data['value'], $data['description'] ?? null);

        $this->auditLogService->log(
            $request->user(),
            'SETTING_UPDATED',
            'Setting',
            null,
            ['key' => $key, 'value' => $old],
            ['key' => $key, 'value' => $data['value']],
            $request
        );

        return response()->json([
            'message' => "Setting '{$key}' updated.",
            'data'    => $setting,
        ], 200);
    }

    /** DELETE /api/settings/{key} */
    public function destroy(Request $request, string $key): JsonResponse
    {
        $deleted = Setting::query()->where('key', $key)->delete();

        if (! $deleted) {
            return response()->json(['message' => "Setting '{$key}' not found."], 404);
        }

        $this->auditLogService->log(
            $request->user(),
            'SETTING_DELETED',
            'Setting',
            null,
            ['key' => $key],
            null,
            $request
        );

        return response()->json(['message' => "Setting '{$key}' deleted."], 200);
    }
}
