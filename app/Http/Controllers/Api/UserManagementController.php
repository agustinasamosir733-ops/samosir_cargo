<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    /** GET /api/users — list all users (admin only) */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->withCount(['shipments', 'appNotifications']);

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%")
                  ->orWhere('company_name', 'like', "%{$term}%");
            });
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $users = $query->orderBy('name')
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($users, 200);
    }

    /** GET /api/users/{user} */
    public function show(User $user): JsonResponse
    {
        $user->loadCount(['shipments', 'createdShipments', 'appNotifications']);

        return response()->json(['data' => $user], 200);
    }

    /** POST /api/users — create user (admin only) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
            'role'         => ['required', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'is_active'    => ['boolean'],
        ]);

        $data['is_active'] = $data['is_active'] ?? true;

        $user = User::create($data);

        $this->auditLogService->log(
            $request->user(),
            'USER_CREATED',
            'User',
            $user->id,
            null,
            $user->only(['name', 'email', 'role']),
            $request
        );

        return response()->json([
            'message' => 'User created successfully.',
            'data'    => $user->makeHidden(['password', 'remember_token']),
        ], 201);
    }

    /** PUT/PATCH /api/users/{user} */
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'email'        => ['sometimes', 'required', 'email', Rule::unique('users')->ignore($user->id)],
            'password'     => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'role'         => ['sometimes', 'required', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'is_active'    => ['boolean'],
        ]);

        // Prevent admin from accidentally locking themselves out
        if (isset($data['is_active']) && ! $data['is_active'] && $user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $old = $user->only(['name', 'email', 'role', 'is_active']);
        $user->update($data);

        $this->auditLogService->log(
            $request->user(),
            'USER_UPDATED',
            'User',
            $user->id,
            $old,
            $user->fresh()->only(['name', 'email', 'role', 'is_active']),
            $request
        );

        return response()->json([
            'message' => 'User updated successfully.',
            'data'    => $user->fresh()->makeHidden(['password', 'remember_token']),
        ], 200);
    }

    /** DELETE /api/users/{user} */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $snapshot = $user->only(['name', 'email', 'role']);
        $userId   = $user->id;

        $user->delete();

        $this->auditLogService->log(
            $request->user(),
            'USER_DELETED',
            'User',
            $userId,
            $snapshot,
            null,
            $request
        );

        return response()->json(['message' => 'User deleted successfully.'], 200);
    }

    /** PATCH /api/users/{user}/toggle-active */
    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $this->auditLogService->log(
            $request->user(),
            $user->is_active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED',
            'User',
            $user->id,
            ['is_active' => ! $user->is_active],
            ['is_active' => $user->is_active],
            $request
        );

        return response()->json([
            'message'   => 'User status toggled.',
            'is_active' => $user->is_active,
        ], 200);
    }
}
