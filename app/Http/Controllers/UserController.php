<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('username')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'username' => ['required', 'regex:/^[a-z0-9_.-]{3,20}$/', 'unique:users,username'],
            'name' => 'required|string|max:100',
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => 'required|string|min:10',
        ]);
        User::create($d + ['must_change_password' => true]);
        ActivityLog::record('CREATE_USER', $d['username'], "Role {$d['role']}");

        return redirect()->route('users.index')->with('ok', 'User ditambahkan.');
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate([
            'username' => ['required', 'regex:/^[a-z0-9_.-]{3,20}$/', Rule::unique('users', 'username')->ignore($user->id)],
            'name' => 'required|string|max:100',
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => 'nullable|string|min:10',
        ]);
        if ($user->role === 'superadmin' && $d['role'] !== 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'Tidak boleh menurunkan role Super Admin terakhir.']);
        }
        if (empty($d['password'])) {
            unset($d['password']);
        } else {
            $d['must_change_password'] = true;
        }
        $user->update($d);
        ActivityLog::record('UPDATE_USER', $user->username, "Role {$user->role}");

        return redirect()->route('users.index')->with('ok', 'User diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Tidak boleh menghapus akun sendiri.']);
        }
        if ($user->role === 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
            return back()->withErrors(['user' => 'Tidak boleh menghapus Super Admin terakhir.']);
        }
        $user->delete();
        ActivityLog::record('DELETE_USER', $user->username, 'User dihapus');

        return back()->with('ok', 'User dihapus.');
    }
}
