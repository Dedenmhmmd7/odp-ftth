<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk — ODP FTTH</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center p-6" style="background:#f7f7f8">

@php
  $err = $errors->first();
  preg_match('/(\d+)\s*detik/', (string) $err, $m);
  $wait = (int) ($m[1] ?? 0);
@endphp

<div class="nv-pop w-full max-w-[448px]">

  <div class="mb-6 text-center">
    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#18181b] text-white">
      <i data-lucide="network" style="width:30px;height:30px"></i>
    </div>
    <h1 class="text-[25px] font-bold leading-tight tracking-[-.02em]">ODP FTTH Management</h1>
    <p class="mt-1 text-[11px] text-[#52525b]">Silakan masuk untuk melanjutkan</p>
  </div>

  <form method="POST" action="{{ route('login.attempt') }}"
        x-data="{ show:false, caps:false, loading:false, wait:@js($wait),
                  init(){ if(this.wait>0){ const t=setInterval(()=>{ this.wait--; if(this.wait<=0) clearInterval(t) },1000) } } }"
        @submit="loading = true"
        class="space-y-4 rounded-2xl border border-[#e4e4e7] bg-white p-6 shadow-[0_24px_48px_-24px_rgba(24,24,27,.18)]">
    @csrf

    @if($err)
      <div class="flex items-start gap-2 rounded-[10px] border border-rose-500/30 bg-rose-500/10 p-3 text-xs text-rose-700" role="alert">
        <i data-lucide="alert-circle" class="mt-0.5 h-3.5 w-3.5 flex-none"></i>
        <span x-show="wait <= 0 || {{ $wait }} === 0">{{ $err }}</span>
        <span x-show="wait > 0" x-cloak>Terlalu banyak percobaan. Coba lagi dalam <strong x-text="wait"></strong> detik.</span>
      </div>
    @endif

    <div>
      <label for="username" class="mb-1.5 block text-[11px] text-[#52525b]">Username</label>
      <input id="username" name="username" value="{{ old('username') }}" required autofocus
             autocomplete="username" autocapitalize="none" spellcheck="false"
             placeholder="Masukkan username"
             class="input h-[42px] rounded-[10px] bg-[#f7f7f8] px-3.5 text-[13px] placeholder:text-[#a1a1aa] focus:bg-white">
    </div>

    <div>
      <label for="password" class="mb-1.5 block text-[11px] text-[#52525b]">Password</label>
      <div class="relative">
        <input id="password" name="password" required autocomplete="current-password"
               placeholder="Masukkan password"
               x-bind:type="show ? 'text' : 'password'"
               @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
               @keydown="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
               class="input h-[42px] rounded-[10px] bg-[#f7f7f8] pl-3.5 pr-24 text-[13px] placeholder:text-[#a1a1aa] focus:bg-white">
        <button type="button" @click="show = !show"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-[10.5px] text-[#52525b] transition-colors duration-[120ms] hover:text-[#18181b]"
                x-bind:aria-pressed="show.toString()" x-text="show ? 'Sembunyikan' : 'Tampilkan'"></button>
      </div>
      <p x-show="caps" x-cloak class="mt-1.5 flex items-center gap-1 text-[11px] text-amber-700">
        <i data-lucide="alert-triangle" class="h-3 w-3"></i> Caps Lock aktif
      </p>
    </div>

    <button type="submit"
            class="flex h-10 w-full items-center justify-center rounded-[10px] bg-[#18181b] text-[13px] font-semibold text-white transition-colors duration-[120ms] hover:bg-[#3f3f46] disabled:cursor-not-allowed disabled:opacity-60"
            x-bind:disabled="loading || wait > 0">
      <span x-show="!loading && wait <= 0">Masuk</span>
      <span x-show="loading" x-cloak>Memproses…</span>
      <span x-show="!loading && wait > 0" x-cloak x-text="'Tunggu ' + wait + ' detik'"></span>
    </button>
  </form>
</div>

</body>
</html>