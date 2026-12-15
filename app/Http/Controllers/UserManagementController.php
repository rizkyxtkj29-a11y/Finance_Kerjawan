<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        $users = User::with(['role', 'unit'])->orderBy('id')->get();
        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissions = Permission::orderBy('group')->orderBy('id')->get();
        $units = Unit::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'permissions', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'unit_id' => $validated['unit_id'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'position' => $validated['position'] ?? null,
            'is_active' => true,
        ]);

        AuditService::log('user_created', $user, null, $user->only(['name', 'email', 'role_id', 'unit_id']), 'Pembuatan akun pengguna baru');

        return redirect()->route('users.index')->with('success', "Pengguna \"{$user->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_id' => ['required', 'exists:roles,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'position' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $old = $user->only(['name', 'role_id', 'unit_id', 'position', 'is_active']);

        $data = [
            'name' => $validated['name'],
            'role_id' => $validated['role_id'],
            'unit_id' => $validated['unit_id'] ?? null,
            'position' => $validated['position'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditService::log('user_updated', $user, $old, $user->only(array_keys($old)), 'Perubahan data atau hak akses pengguna');

        return redirect()->route('users.index')->with('success', "Data pengguna \"{$user->name}\" berhasil diperbarui.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->slug === 'direktur') {
            return back()->with('error', 'Hak akses Direktur selalu penuh dan tidak dapat dikurangi.');
        }

        $permIds = $request->input('permissions', []);
        $old = $role->permissions()->pluck('slug')->all();
        $role->permissions()->sync($permIds);
        $new = $role->permissions()->pluck('slug')->all();

        AuditService::log('role_permissions_updated', $role, ['permissions' => $old], ['permissions' => $new], 'Pengaturan hak akses role');

        return redirect()->route('users.index')->with('success', "Hak akses role {$role->name} berhasil diperbarui.");
    }
}
