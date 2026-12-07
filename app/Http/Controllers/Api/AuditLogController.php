<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /** GET /api/audit-logs — admin only */
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user:id,name,role');

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->string('entity_type'));
        }

        if ($request->filled('entity_id')) {
            $query->where('entity_id', (int) $request->integer('entity_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->integer('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->string('date_from') . ' 00:00:00');
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->string('date_to') . ' 23:59:59');
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('action', 'like', "%{$term}%")
                  ->orWhere('entity_type', 'like', "%{$term}%")
                  ->orWhere('ip_address', 'like', "%{$term}%");
            });
        }

        $logs = $query->orderByDesc('created_at')
            ->paginate((int) $request->integer('per_page', 20));

        return response()->json($logs, 200);
    }

    /** GET /api/audit-logs/{id} */
    public function show(AuditLog $auditLog): JsonResponse
    {
        $auditLog->load('user:id,name,role');

        return response()->json(['data' => $auditLog], 200);
    }
}
