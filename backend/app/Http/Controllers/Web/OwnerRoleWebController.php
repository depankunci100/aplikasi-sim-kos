<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\OwnerRole;
use App\Models\Property;
use App\Models\User;
use App\Support\MenuCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnerRoleWebController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $properties = $this->getManagedProperties($user);
        $propertyIds = $properties->pluck('id')->all();

        $rolesQuery = OwnerRole::withCount('users')->latest();
        if (!$user->isMasterAdmin()) {
            $rolesQuery->where('owner_id', $user->id);
        }
        $roles = $rolesQuery->get();

        // Daftar staf pada properti milik Owner
        $staffUserIds = empty($propertyIds)
            ? collect()
            : DB::table('property_users')
                ->whereIn('property_id', $propertyIds)
                ->pluck('user_id')
                ->unique();

        $staffMembers = User::with(['ownerRole', 'properties:id,name'])
            ->whereIn('id', $staffUserIds)
            ->whereNotIn('role', [Role::MASTER_ADMIN->value, Role::OWNER->value, Role::TENANT->value])
            ->orderBy('name')
            ->get();

        $menuGroups = MenuCatalog::groups();

        return view('dashboard.roles.index', compact('roles', 'staffMembers', 'properties', 'menuGroups'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $validMenuKeys = MenuCatalog::allKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'base_role' => ['nullable', 'in:manager,receptionist,staff'],
            'description' => ['nullable', 'string', 'max:500'],
            'allowed_menus' => ['nullable', 'array'],
            'allowed_menus.*' => ['string', Rule::in($validMenuKeys)],
        ]);

        $baseRole = $validated['base_role'] ?? 'manager';
        $allowedMenus = array_values(array_unique(array_merge(['dashboard'], $validated['allowed_menus'] ?? [])));

        $baseSlug = Str::slug($validated['name']) ?: 'role';
        $slug = $baseSlug;
        $counter = 1;
        while (OwnerRole::where('owner_id', $user->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$counter);
        }

        OwnerRole::create([
            'owner_id' => $user->id,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'base_role' => $baseRole,
            'description' => $validated['description'] ?? null,
            'allowed_menus' => $allowedMenus,
            'is_active' => true,
        ]);

        return back()->with('success', "Role \"{$validated['name']}\" berhasil ditambahkan dengan " . count($allowedMenus) . ' menu aktif.');
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        $role = $this->findAuthorizedRole($id, $user);
        $validMenuKeys = MenuCatalog::allKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'base_role' => ['nullable', 'in:manager,receptionist,staff'],
            'description' => ['nullable', 'string', 'max:500'],
            'allowed_menus' => ['nullable', 'array'],
            'allowed_menus.*' => ['string', Rule::in($validMenuKeys)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $baseRole = $validated['base_role'] ?? 'manager';
        $allowedMenus = array_values(array_unique(array_merge(['dashboard'], $validated['allowed_menus'] ?? [])));

        DB::transaction(function () use ($role, $validated, $baseRole, $allowedMenus, $request) {
            $oldBaseRole = $role->base_role;

            $role->update([
                'name' => trim($validated['name']),
                'base_role' => $baseRole,
                'description' => $validated['description'] ?? null,
                'allowed_menus' => $allowedMenus,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($oldBaseRole !== $baseRole) {
                $userIds = User::where('owner_role_id', $role->id)->pluck('id');
                if ($userIds->isNotEmpty()) {
                    User::whereIn('id', $userIds)->update(['role' => $baseRole]);
                    DB::table('property_users')->whereIn('user_id', $userIds)->update(['role' => $baseRole]);
                }
            }
        });

        return back()->with('success', "Pengaturan hak akses menu untuk role \"{$role->name}\" berhasil disimpan.");
    }

    public function destroyRole(int $id): RedirectResponse
    {
        $user = auth()->user();
        $role = $this->findAuthorizedRole($id, $user);

        if ($role->users()->count() > 0) {
            return back()->with('error', "Role \"{$role->name}\" masih digunakan oleh {$role->users()->count()} staf. Ubah role staf terlebih dahulu sebelum menghapus.");
        }

        $name = $role->name;
        $role->delete();

        return back()->with('success', "Role \"{$name}\" berhasil dihapus.");
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $properties = $this->getManagedProperties($user);
        $allowedPropIds = $properties->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6'],
            'owner_role_id' => ['required', 'exists:owner_roles,id'],
            'property_ids' => ['required', 'array', 'min:1'],
            'property_ids.*' => ['integer', Rule::in($allowedPropIds)],
        ]);

        $customRole = $this->findAuthorizedRole((int) $validated['owner_role_id'], $user);

        DB::transaction(function () use ($validated, $customRole) {
            $staff = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => $customRole->base_role,
                'owner_role_id' => $customRole->id,
                'is_active' => true,
            ]);

            $syncData = [];
            foreach ($validated['property_ids'] as $pid) {
                $syncData[(int) $pid] = ['role' => $customRole->base_role];
            }
            $staff->properties()->sync($syncData);
        });

        return back()->with('success', "Akun staf \"{$validated['name']}\" berhasil dibuat dengan role \"{$customRole->name}\".");
    }

    public function assignStaffRole(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        $properties = $this->getManagedProperties($user);
        $allowedPropIds = $properties->pluck('id')->all();

        $staff = User::findOrFail($id);
        if ($staff->isMasterAdmin() || $staff->isOwner() || $staff->isTenant()) {
            return back()->with('error', 'Hanya akun staf yang dapat diubah role-nya dari sini.');
        }

        if (!$user->isMasterAdmin()) {
            $belongs = DB::table('property_users')
                ->where('user_id', $staff->id)
                ->whereIn('property_id', $allowedPropIds)
                ->exists();
            if (!$belongs) {
                abort(403, 'Staf ini tidak terdaftar pada properti Anda.');
            }
        }

        $validated = $request->validate([
            'owner_role_id' => ['nullable', 'exists:owner_roles,id'],
            'property_ids' => ['nullable', 'array'],
            'property_ids.*' => ['integer', Rule::in($allowedPropIds)],
        ]);

        $customRole = !empty($validated['owner_role_id'])
            ? $this->findAuthorizedRole((int) $validated['owner_role_id'], $user)
            : null;

        DB::transaction(function () use ($staff, $customRole, $validated, $allowedPropIds) {
            if ($customRole) {
                $staff->update([
                    'owner_role_id' => $customRole->id,
                    'role' => $customRole->base_role,
                ]);
            } else {
                $staff->update(['owner_role_id' => null]);
            }

            if (!empty($validated['property_ids'])) {
                $roleStr = $customRole ? $customRole->base_role : ($staff->role instanceof Role ? $staff->role->value : (string) $staff->role);
                DB::table('property_users')
                    ->where('user_id', $staff->id)
                    ->whereIn('property_id', $allowedPropIds)
                    ->delete();

                foreach ($validated['property_ids'] as $pid) {
                    DB::table('property_users')->insert([
                        'property_id' => (int) $pid,
                        'user_id' => $staff->id,
                        'role' => $roleStr,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        $roleLabel = $customRole ? $customRole->name : 'Default Bawaan';

        return back()->with('success', "Role untuk {$staff->name} berhasil diperbarui menjadi \"{$roleLabel}\".");
    }

    private function findAuthorizedRole(int $id, User $user): OwnerRole
    {
        $role = OwnerRole::findOrFail($id);
        if (!$user->isMasterAdmin() && $role->owner_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses pada role ini.');
        }

        return $role;
    }

    private function getManagedProperties(User $user)
    {
        if ($user->isMasterAdmin()) {
            return Property::where('is_active', true)->orderBy('name')->get();
        }

        $directIds = Property::where('owner_id', $user->id)->pluck('id')->all();
        $pivotIds = DB::table('property_users')
            ->where('user_id', $user->id)
            ->pluck('property_id')
            ->all();
        $ids = array_values(array_unique(array_merge($directIds, $pivotIds)));

        return Property::whereIn('id', $ids)->where('is_active', true)->orderBy('name')->get();
    }
}
