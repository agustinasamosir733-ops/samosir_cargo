<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = User::query()->withCount('shipments');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        return view('users.index', [
            'users' => $query->orderBy('role')->orderBy('name')->paginate(12)->withQueryString(),
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'company_name' => $data['company_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->auditLogService->log($request->user(), 'USER_CREATED', 'User', $user->id, null, $user->only(['name', 'email', 'role']), $request);

        return redirect()->route('users.index')->with('success', "User {$user->name} created.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(User::ROLES)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $user->only(['name', 'role', 'company_name', 'phone', 'is_active']);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active administrator account.']);
        }

        $user->update([
            'name' => $data['name'],
            'role' => $data['role'],
            'company_name' => $data['company_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogService->log($request->user(), 'USER_UPDATED', 'User', $user->id, $old, $user->only(['name', 'role', 'is_active']), $request);

        return redirect()->route('users.index')->with('success', "User {$user->name} updated.");
    }
}
