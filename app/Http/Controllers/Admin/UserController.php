<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')->withCount('formulasi')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('email', 'like', '%'.$request->string('q').'%')))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'exists:roles,name'],
        ]);
        $user = User::create(['name' => $v['name'], 'email' => $v['email'], 'password' => $v['password'], 'email_verified_at' => now()]);
        $user->syncRoles([$v['role']]);

        return back()->with('success', 'Pengguna ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'exists:roles,name'],
            'password' => ['nullable', Password::defaults()],
        ]);
        if ($user->id === $request->user()->id && $v['role'] !== 'admin' && $user->hasRole('admin')) {
            return back()->withErrors(['role' => 'Anda tidak dapat mencabut peran admin dari akun sendiri.']);
        }
        $user->update(array_filter(['name' => $v['name'], 'email' => $v['email'], 'password' => $v['password'] ?? null]));
        $lama = $user->getRoleNames()->all();
        $user->syncRoles([$v['role']]);
        if ($lama !== [$v['role']]) {
            AuditLogger::log('ubah peran', $user, ['lama' => $lama, 'baru' => [$v['role']]]);
        }

        return back()->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat menghapus akun sendiri.');
        $user->delete();

        return back()->with('success', 'Pengguna dihapus.');
    }
}
