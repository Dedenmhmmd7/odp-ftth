<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b72bc">
<title>Masuk | ODP Management</title>
<link rel="icon" type="image/png" href="{{ asset('images/logo-aiti.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
  :root { --blue:#0b72bc; --blue-deep:#075b98; --ink:#102b40; --muted:#657789; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'DM Sans',sans-serif; color:var(--ink); }
  [x-cloak] { display:none!important; }
  .page-shell { min-height:100svh; position:relative; overflow:hidden; display:grid; place-items:center; padding:34px 22px; background:#f3f7fa; }
  .page-shell:before,.page-shell:after { content:""; position:absolute; border-radius:50%; pointer-events:none; }
  .page-shell:before { width:620px;height:620px;top:-350px;left:-230px;background:radial-gradient(circle,rgba(11,114,188,.13),transparent 68%); }
  .page-shell:after { width:720px;height:720px;right:-400px;bottom:-480px;background:radial-gradient(circle,rgba(255,119,41,.14),transparent 68%); }
  .login-wrap { width:min(100%,440px); position:relative;z-index:1; }
  .brand { text-align:center;margin-bottom:26px; }
  .brand-logo { width:154px;height:auto;max-width:55%;object-fit:contain;margin:0 auto 20px;display:block; }
  .eyebrow { display:inline-flex;align-items:center;gap:8px;color:var(--blue);font-size:11px;letter-spacing:.15em;text-transform:uppercase;font-weight:700;margin-bottom:9px; }
  .eyebrow:before { content:"";width:20px;height:2px;border-radius:2px;background:#ff7729; }
  h1 { font-family:'Manrope','DM Sans',sans-serif;font-size:clamp(26px,6vw,32px);line-height:1.18;letter-spacing:-.045em;margin:0;font-weight:800;color:#102b40; }
  .brand-copy { color:var(--muted);font-size:14px;margin:9px 0 0; }
  .card { background:rgba(255,255,255,.94);border:1px solid #e2eaf0;border-radius:22px;padding:30px;box-shadow:0 24px 70px -35px rgba(20,59,86,.34),0 5px 18px rgba(20,59,86,.045);position:relative; }
  .card:before { content:"";position:absolute;left:30px;right:30px;top:0;height:3px;background:linear-gradient(90deg,#0b72bc 0 72%,#ff7729 72%);border-radius:0 0 4px 4px; }
  .card-heading { margin:0 0 23px;font-size:17px;font-weight:700;letter-spacing:-.02em; }
  .field { margin-top:17px; }
  label { display:block;font-size:12px;font-weight:600;color:#344d60;margin-bottom:7px; }
  .input { display:block;width:100%;height:48px;border:1px solid #dce5eb;border-radius:12px;background:#f8fafb;padding:0 14px;color:#17374d;font:500 14px 'DM Sans',sans-serif;transition:border-color .16s,box-shadow .16s,background .16s; }
  .input::placeholder { color:#9aa9b5;font-weight:400; }
  .input:focus { outline:none;border-color:var(--blue);background:#fff;box-shadow:0 0 0 4px rgba(11,114,188,.12); }
  .password-input { padding-right:104px; }
  .password-wrap { position:relative; }
  .toggle { position:absolute;right:12px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:7px 3px;color:#597083;font:600 11px 'DM Sans',sans-serif;cursor:pointer; }
  .toggle:hover { color:var(--blue); }
  .toggle:focus-visible,.submit:focus-visible { outline:3px solid rgba(11,114,188,.35);outline-offset:3px; }
  .caps { color:#9a5b00;font-size:12px;margin:7px 0 0; }
  .error { display:flex;gap:10px;align-items:flex-start;border:1px solid #fecaca;background:#fff5f5;color:#a52626;border-radius:12px;padding:12px 13px;font-size:12px;line-height:1.5;margin:0 0 18px; }
  .error-mark { width:19px;height:19px;flex:none;border:1px solid #e69a9a;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:12px; }
  .submit { display:flex;width:100%;height:48px;align-items:center;justify-content:center;gap:9px;border:0;border-radius:12px;margin-top:25px;background:linear-gradient(110deg,#0b72bc,#0866a8);color:white;font:700 14px 'DM Sans',sans-serif;box-shadow:0 9px 18px -10px rgba(11,114,188,.85);cursor:pointer;transition:transform .15s,box-shadow .15s,filter .15s; }
  .submit:hover:not(:disabled) { transform:translateY(-1px);box-shadow:0 13px 22px -12px rgba(11,114,188,.9);filter:saturate(1.1); }
  .submit:disabled { opacity:.65;cursor:not-allowed; }
  .submit-arrow { font-size:17px;line-height:1; }
  .secure-note { display:flex;align-items:center;justify-content:center;gap:7px;color:#758696;font-size:11px;margin:17px 0 0; }
  .secure-icon { color:#56816c;font-size:13px; }
  footer { text-align:center;color:#80909d;font-size:11px;margin-top:24px; }
  @media(max-width:480px) { .page-shell{padding:26px 17px}.brand{margin-bottom:22px}.brand-logo{width:138px;margin-bottom:16px}.card{padding:26px 21px;border-radius:19px}.card:before{left:21px;right:21px} }
  @media(prefers-reduced-motion:reduce) { *,*:before,*:after{scroll-behavior:auto!important;transition:none!important} }
</style>
</head>
<body>
@php
  $err = $errors->first();
  preg_match('/(\d+)\s*detik/', (string) $err, $m);
  $wait = (int) ($m[1] ?? 0);
@endphp

<main class="page-shell">
  <section class="login-wrap" aria-label="Form masuk ODP Management">
    <header class="brand">
      <img src="{{ asset('images/logo-aiti.png') }}" alt="Logo AITI" class="brand-logo">
      <div class="eyebrow">AITI Media Kreasi</div>
      <h1>ODP Management</h1>
      <p class="brand-copy">Silakan masuk untuk melanjutkan</p>
    </header>

    <form method="POST" action="{{ route('login.attempt') }}"
          x-data="{ show:false, caps:false, loading:false, wait:@js($wait),
                    init(){ if(this.wait>0){ const t=setInterval(()=>{ this.wait--; if(this.wait<=0) clearInterval(t) },1000) } } }"
          @submit="loading = true" class="card">
      @csrf
      <h2 class="card-heading">Masuk ke akun Anda</h2>

      @if($err)
        <div class="error" role="alert">
          <span class="error-mark" aria-hidden="true">!</span>
          <span x-show="wait <= 0 || {{ $wait }} === 0">{{ $err }}</span>
          <span x-show="wait > 0" x-cloak>Terlalu banyak percobaan. Coba lagi dalam <strong x-text="wait"></strong> detik.</span>
        </div>
      @endif

      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" required autofocus
               autocomplete="username" autocapitalize="none" spellcheck="false"
               placeholder="Masukkan username" class="input">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input id="password" name="password" required autocomplete="current-password"
                 placeholder="Masukkan password" x-bind:type="show ? 'text' : 'password'"
                 @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                 @keydown="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                 class="input password-input">
          <button type="button" @click="show = !show" class="toggle"
                  x-bind:aria-pressed="show.toString()" x-text="show ? 'Sembunyikan' : 'Tampilkan'"></button>
        </div>
        <p x-show="caps" x-cloak class="caps" role="status">Caps Lock aktif</p>
      </div>

      <button type="submit" class="submit" x-bind:disabled="loading || wait > 0">
        <span x-show="!loading && wait <= 0">Masuk</span>
        <span x-show="loading" x-cloak>Memproses…</span>
        <span x-show="!loading && wait > 0" x-cloak x-text="'Tunggu ' + wait + ' detik'"></span>
        <span class="submit-arrow" aria-hidden="true" x-show="!loading && wait <= 0">→</span>
      </button>
      <p class="secure-note"><span class="secure-icon" aria-hidden="true">●</span> Akses aman untuk pengguna terdaftar</p>
    </form>

    <footer>© {{ date('Y') }} AITI Media Kreasi</footer>
  </section>
</main>
</body>
</html>
