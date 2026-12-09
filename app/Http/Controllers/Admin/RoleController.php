<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\ActivityLogger;
use App\Support\RolePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Roles/Index', [
            'roles' => Role::query()
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get()
                ->map(function (Role $role) {
                    $base = UserRole::tryFrom($role->base_role ?: $role->key);

                    return [
                        'id' => $role->id,
                        'key' => $role->key,
                        'name' => $role->is_system && $base
                            ? $base->label()
                            : $role->name,
                        'base_role' => $role->base_role ?: $role->key,
                        'is_system' => $role->is_system,
                        'permissions' => $role->permissionValues(),
                    ];
                })
                ->values()
                ->all(),
            'baseRoles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->values()->all(),
            'permissions' => RolePermissions::allPermissions(),
            'assignable' => collect(UserRole::cases())->mapWithKeys(fn (UserRole $role) => [$role->value => RolePermissions::assignableValuesFor($role)])->all(),
            'defaults' => collect(UserRole::cases())->mapWithKeys(fn (UserRole $role) => [$role->value => array_values(array_intersect(RolePermissions::defaultValuesFor($role), RolePermissions::assignableValuesFor($role)))])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'base_role' => ['required', Rule::in(array_map(fn (UserRole $role) => $role->value, UserRole::cases()))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(RolePermissions::assignableValuesFor($request->input('base_role', 'learner')))],
        ]);

        $key = Str::of($validated['name'])->lower()->slug('_')->substr(0, 32)->toString();
        $key = $key === '' ? 'role_'.Str::random(8) : $key;

        $original = $key;
        $index = 2;

        while (Role::query()->where('key', $key)->exists()) {
            $suffix = '_'.$index;
            $key = Str::limit($original, 32 - strlen($suffix), '').$suffix;
            $index++;
        }

        Role::query()->create([
            'key' => $key,
            'name' => $validated['name'],
            'base_role' => $validated['base_role'],
            'permissions' => array_values(array_unique([
                ...RolePermissions::alwaysIncludedValuesFor($validated['base_role']),
                ...($validated['permissions'] ?? RolePermissions::defaultValuesFor($validated['base_role'])),
            ])),
            'is_system' => false,
        ]);

        return back()->with('success', __('admin.roles.flash.created'));
    }

    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        $validPermissionValues = array_map(fn ($permission) => $permission['value'], RolePermissions::allPermissions());

        $validated = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => [Rule::in($validPermissionValues)],
        ]);

        $role->update([
            'permissions' => collect($validated['permissions'] ?? [])->unique()->values()->all(),
        ]);

        ActivityLogger::record(
            ActivityAction::RolePermissionsUpdated,
            'role',
            (string) $role->key,
            (string) $role->name,
        );

        return back()->with('success', __('admin.roles.flash.permissions_updated'));
    }
}
