<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $r)
    {
        $r->validate(['username' => 'required|string', 'password' => 'required|string']);
        $username = Str::lower($r->input('username'));
        $key = $username.'|'.$r->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);

            return back()->withErrors(['username' => "Terlalu banyak percobaan. Coba lagi dalam {$s} detik."])->onlyInput('username');
        }

        if (Auth::attempt(['username' => $username, 'password' => $r->input('password')])) {
            RateLimiter::clear($key);
            $r->session()->regenerate();
            ActivityLog::record('LOGIN', 'Auth', 'Login berhasil');

            return redirect()->intended('/dashboard');
        }

        RateLimiter::hit($key, 30);

        return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
    }

    public function logout(Request $r)
    {
        ActivityLog::record('LOGOUT', 'Auth', 'Logout');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showChange()
    {
        return view('password');
    }

    public function change(Request $r)
    {
        $r->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:10', 'confirmed', 'different:current_password'],
        ]);
        $u = $r->user();
        $u->update(['password' => $r->input('password'), 'must_change_password' => false]);
        ActivityLog::record('UPDATE_USER', $u->username, 'Mengganti password sendiri');

        return redirect()->route('dashboard')->with('ok', 'Password berhasil diganti.');
    }
}
