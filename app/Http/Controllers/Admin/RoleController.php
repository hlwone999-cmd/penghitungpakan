<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('name')->get(),
            'label' => RolePermissionSeeder::PERMISSIONS,
        ]);
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role, 'permissions' => Permission::orderBy('name')->get(), 'label' => RolePermissionSeeder::PERMISSIONS]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        AuditLog::catat('created', $role, 'Membuat peran '.$role->name, null, ['permissions' => $data['permissions'] ?? []]);

        return redirect()->route('admin.roles.index')->with('sukses', 'Peran dibuat.');
    }

    public function edit(Role $role)
    {
        return view('admin.roles.form', ['role' => $role, 'permissions' => Permission::orderBy('name')->get(), 'label' => RolePermissionSeeder::PERMISSIONS]);
    }

    public function update(Request $request, Role $role)
    {
        $data = $this->validasi($request, $role);
        $lama = $role->permissions->pluck('name')->all();
        if ($role->name !== 'admin') {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);
        }
        AuditLog::catat('updated', $role, 'Mengubah hak akses peran '.$role->name, ['permissions' => $lama], ['permissions' => $data['permissions'] ?? []]);

        return redirect()->route('admin.roles.index')->with('sukses', $role->name === 'admin' ? 'Peran admin selalu memiliki seluruh akses.' : 'Peran diperbarui.');
    }

    public function destroy(Role $role)
    {
        abort_if(in_array($role->name, ['admin', 'nutrisionis', 'mahasiswa'], true), 422, 'Peran bawaan tidak dapat dihapus.');
        AuditLog::catat('deleted', $role, 'Menghapus peran '.$role->name);
        $role->delete();

        return back()->with('sukses', 'Peran dihapus.');
    }

    private function validasi(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('roles', 'name')->ignore($role?->id)],
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ], ['name.regex' => 'Nama peran hanya huruf kecil, angka, - dan _.']);
    }
}
