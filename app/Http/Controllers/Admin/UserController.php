<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')->withCount('formulasi')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['aktif' => true]), 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $user = User::create($data + ['email_verified_at' => now()]);
        $user->syncRoles($request->input('roles', []));

        return redirect()->route('admin.users.index')->with('sukses', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validasi($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === $request->user()->id) {
            $data['aktif'] = true; // tidak boleh menonaktifkan diri sendiri
        }
        $user->update($data);
        $roles = $request->input('roles', []);
        if ($user->id === $request->user()->id && ! in_array('admin', $roles, true)) {
            $roles[] = 'admin';
        }
        $lama = $user->getRoleNames()->all();
        $user->syncRoles($roles);
        if ($lama != $user->fresh()->getRoleNames()->all()) {
            \App\Models\AuditLog::catat('updated', $user, 'Mengubah peran pengguna '.$user->email, ['peran' => $lama], ['peran' => $roles]);
        }

        return redirect()->route('admin.users.index')->with('sukses', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat menghapus akun sendiri.');
        $user->delete();

        return back()->with('sukses', 'Pengguna dihapus.');
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'institusi' => 'nullable|string|max:255',
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'roles' => 'array',
            'roles.*' => 'exists:roles,name',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        unset($data['roles']);

        return $data;
    }
}
