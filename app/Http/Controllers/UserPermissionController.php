<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserPermissionController extends Controller
{
    /**
     * Display the User Permissions Control Panel for Super Admin (all shops) or Shop Owner (own shop).
     */
    public function index(Request $request): View
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $isSuperAdmin = $viewer->hasRole(Role::SUPER_ADMIN);
        $selectedShopId = $isSuperAdmin ? $request->integer('shop_id') : (int) ($viewer->shop_id ?? 0);

        $usersQuery = User::query()
            ->with(['role', 'shop'])
            ->whereHas('role', fn ($q) => $q->where('name', '!=', Role::SUPER_ADMIN))
            ->orderBy('shop_id')
            ->orderBy('role_id')
            ->orderBy('name');

        if (! $isSuperAdmin) {
            $usersQuery->where('shop_id', $viewer->shop_id);
        } elseif ($selectedShopId > 0) {
            $usersQuery->where('shop_id', $selectedShopId);
        }

        $users = $usersQuery->get();
        $shops = $isSuperAdmin ? Shop::orderBy('name')->get() : collect();
        $assignableRoles = Role::query()
            ->whereIn('name', [Role::ADMIN, Role::MANAGER, Role::CASHIER, Role::STAFF, Role::KITCHEN])
            ->orderBy('id')
            ->get();

        return view('admin.permissions', [
            'users' => $users,
            'shops' => $shops,
            'selectedShopId' => $selectedShopId,
            'isSuperAdmin' => $isSuperAdmin,
            'assignableRoles' => $assignableRoles,
            'availablePermissions' => User::AVAILABLE_PERMISSIONS,
            'viewer' => $viewer,
        ]);
    }

    /**
     * Update a user's assigned role and granular per-user permission checkboxes.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $this->authorizeTargetUser($viewer, $user);

        $allowedRoles = [Role::MANAGER, Role::CASHIER, Role::STAFF, Role::KITCHEN];
        if ($viewer->hasRole(Role::SUPER_ADMIN)) {
            $allowedRoles[] = Role::ADMIN;
        }

        $validated = $request->validate([
            'role_name' => ['nullable', 'string', Rule::in($allowedRoles)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable'],
        ]);

        $oldValues = [
            'role' => $user->role?->name,
            'permissions' => $user->resolvedPermissions(),
        ];

        $submitted = is_array($validated['permissions'] ?? null) ? $validated['permissions'] : [];
        $normalizedPermissions = [];
        foreach (array_keys(User::AVAILABLE_PERMISSIONS) as $permKey) {
            $normalizedPermissions[$permKey] = ! empty($submitted[$permKey]);
        }

        $updatePayload = [
            'permissions' => $normalizedPermissions,
        ];

        if (! empty($validated['role_name']) && ! $user->hasRole(Role::ADMIN)) {
            $newRole = Role::where('name', $validated['role_name'])->first();
            if ($newRole !== null) {
                $updatePayload['role_id'] = $newRole->id;
            }
        } elseif (! empty($validated['role_name']) && $viewer->hasRole(Role::SUPER_ADMIN)) {
            $newRole = Role::where('name', $validated['role_name'])->first();
            if ($newRole !== null) {
                $updatePayload['role_id'] = $newRole->id;
            }
        }

        $user->update($updatePayload);
        $user->load('role');

        AuditLog::create([
            'user_id' => Auth::id(),
            'event_type' => 'user_permissions_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => $oldValues,
            'new_values' => [
                'target_email' => $user->email,
                'role' => $user->role?->name,
                'permissions' => $user->resolvedPermissions(),
            ],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', "Permissions updated for '{$user->name}' ({$user->role?->label}).");
    }

    /**
     * Reset a user's custom permission overrides back to their role's default matrix.
     */
    public function resetDefaults(Request $request, User $user): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $this->authorizeTargetUser($viewer, $user);

        $user->update(['permissions' => null]);

        return back()->with('status', "Permissions for '{$user->name}' reset to default '{$user->role?->label}' permissions.");
    }

    /**
     * Ensure the current viewer is allowed to modify the target user's permissions.
     */
    private function authorizeTargetUser(User $viewer, User $target): void
    {
        abort_if($target->hasRole(Role::SUPER_ADMIN), 403, 'Super Admin permissions cannot be modified here.');

        if (! $viewer->hasRole(Role::SUPER_ADMIN)) {
            abort_unless(
                $viewer->shop_id !== null && $target->shop_id === $viewer->shop_id,
                403,
                'You can only manage permissions for staff belonging to your own shop.'
            );
        }
    }
}
