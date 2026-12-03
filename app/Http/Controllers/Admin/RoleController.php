<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('id')->get(),
            'deskripsi' => RolePermissionSeeder::PERMISSIONS,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name' => ['required', 'alpha_dash', 'max:50', 'unique:roles,name'],
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);
        $role = Role::create(['name' => $v['name'], 'guard_name' => 'web']);
        $role->syncPermissions($v['permissions'] ?? []);
        AuditLogger::log('buat peran', null, ['peran' => $role->name, 'izin' => $v['permissions'] ?? []], $role->name);

        return back()->with('success', 'Peran '.$role->name.' dibuat.');
    }

    public function update(Request $request, Role $role)
    {
        $v = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);
        $perms = $v['permissions'] ?? [];
        if ($role->name === 'admin') {
            // Admin selalu memegang izin pengelolaan agar sistem tidak terkunci.
            $perms = array_unique(array_merge($perms, ['kelola pengguna', 'kelola peran']));
        }
        $lama = $role->permissions->pluck('name')->all();
        $role->syncPermissions($perms);
        AuditLogger::log('ubah izin peran', null, ['lama' => $lama, 'baru' => $perms], $role->name);

        return back()->with('success', 'Hak akses peran '.$role->name.' diperbarui.');
    }

    public function destroy(Role $role)
    {
        abort_if(in_array($role->name, ['admin', 'nutrisionis', 'mahasiswa'], true), 422, 'Peran bawaan tidak dapat dihapus.');
        AuditLogger::log('hapus peran', null, null, $role->name);
        $role->delete();

        return back()->with('success', 'Peran dihapus.');
    }
}
