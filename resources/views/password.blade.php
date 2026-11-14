@extends('layouts.app')
@section('title', 'Ganti Password')
@section('subtitle', 'Perbarui password akun Anda.')
@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="card max-w-md space-y-3">
        @csrf
        @if (auth()->user()->must_change_password)
            <p class="rounded-md bg-amber-50 p-2 text-sm text-amber-800">Anda wajib mengganti password sebelum melanjutkan.
            </p>
        @endif
        <div><label class="lbl">Password saat ini</label><input type="password" name="current_password" class="input"
                required></div>
        <div><label class="lbl">Password baru (min. 10 karakter)</label><input type="password" name="password"
                class="input" required minlength="10"></div>
        <div><label class="lbl">Ulangi password baru</label><input type="password" name="password_confirmation"
                class="input" required></div>
        <button class="btn btn-primary">Simpan</button>
    </form>
@endsection
