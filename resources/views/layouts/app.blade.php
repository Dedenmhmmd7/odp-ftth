<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'ODP FTTH') — ODP FTTH</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard', 'layout-dashboard'],
        ['odp.index', 'ODP', 'odp*', 'server'],
        ['topology', 'Topologi', 'topology', 'network'],
        ['customers.index', 'Pelanggan', 'customers*', 'users'],
    ];
    if (auth()->user()->can('super')) {
        $nav[] = ['trash.index', 'Recycle Bin', 'trash*', 'trash-2'];
        $nav[] = ['logs.index', 'Log Aktivitas', 'logs*', 'scroll-text'];
        $nav[] = ['users.index', 'User', 'users*', 'user-cog'];
    }
@endphp

<body class="flex min-h-screen" x-data="shell()"
    :class="{ 'nav-open': open && mobile, 'nav-collapsed': !open && !mobile }">

    <aside id="nv-sidebar" :inert="!open" aria-label="Navigasi utama">
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#18181b] text-white"><i
                    data-lucide="network" class="h-5 w-5"></i></div>
            <div>
                <div class="text-[17px] font-bold tracking-[-.02em]">ODP FTTH</div>
                <div class="text-[11px] text-[#71717a]">Management v1.0</div>
            </div>
        </div>
        <nav class="space-y-1">
            @foreach ($nav as $n)
                <a href="{{ route($n[0]) }}" @click="mobile && close()"
                    class="nv-item {{ request()->routeIs($n[2]) ? 'active' : '' }}">
                    <i data-lucide="{{ $n[3] }}"></i><span class="flex-1">{{ $n[1] }}</span>
                    @if ($n[0] === 'trash.index' && $trashCount > 0)
                        <span class="rounded-full bg-[#18181b] px-2 text-[11px] text-white">{{ $trashCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="mt-auto pt-6">
        <div class="rounded-[10px] border border-[#e4e4e7] bg-white p-3">
            <div class="mb-3 flex items-center gap-3">
            <div class="nv-avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="min-w-0">
                <div class="truncate text-sm font-semibold">{{ auth()->user()->name }}</div>
                <div class="truncate text-xs text-[#71717a]">{{ auth()->user()->roleLabel() }} · {{ auth()->user()->username }}</div>
            </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="btn w-full"><i data-lucide="log-out" class="h-4 w-4"></i> Keluar</button></form>
        </div>
        </div>
        </div>
    </aside>
    <div id="nv-scrim" @click="close()" aria-hidden="true"></div>

    <main class="flex min-w-0 flex-1 flex-col">
        <header
            class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-[#e4e4e7] bg-white/90 px-4 py-3 backdrop-blur-[8px] md:px-6">
            <div class="flex items-center gap-3">
                <button id="nv-toggle" type="button" class="btn !w-8 !px-0" @click="toggle()"
                    aria-controls="nv-sidebar" :aria-expanded="open.toString()" aria-label="Buka/tutup menu">
                    <i data-lucide="panel-left" class="h-4 w-4"></i></button>
                <div>
                    <div class="text-[11px] text-[#71717a]">ODP FTTH › @yield('title')</div>
                    <h1 class="text-[18px] font-semibold leading-tight tracking-[-.015em]">@yield('title')</h1>
                    @hasSection('subtitle')<p class="text-xs text-[#71717a]">@yield('subtitle')</p>@endif
                </div>
            </div>
            <div class="flex items-center gap-2">
  @can('super')
    <div class="relative" x-data="{menu:false}" @keydown.escape.window="menu=false" @click.outside="menu=false">
      <button type="button" class="btn" @click="menu=!menu" aria-haspopup="true" x-bind:aria-expanded="menu.toString()">
        <i data-lucide="database-backup" class="h-4 w-4"></i> Backup
      </button>
      <div x-show="menu" x-cloak x-transition.opacity.duration.180ms
     style="width:288px;max-width:calc(100vw - 32px)"
     class="absolute right-0 top-full z-50 mt-2 rounded-[10px] border border-[#e4e4e7] bg-white p-4 shadow-[0_24px_48px_-24px_rgba(24,24,27,.28)]">
  <div class="text-sm font-semibold">Backup &amp; Restore</div>
  <p class="mb-3 mt-0.5 text-xs text-[#71717a]">Unduh cadangan atau pulihkan dari berkas JSON.</p>

  <a href="{{ route('export.json') }}" class="btn w-full whitespace-nowrap">
    <i data-lucide="download" class="h-4 w-4"></i> Ekspor JSON
  </a>

  <div class="my-3 border-t border-[#efeff1]"></div>

  <form method="POST" action="{{ route('import') }}" enctype="multipart/form-data" class="space-y-2"
        data-confirm="Data saat ini akan DIGANTI oleh isi berkas. Snapshot dibuat otomatis. Lanjutkan?" data-title="Impor data?" data-ok="Impor">
    @csrf
    <label class="lbl">Berkas JSON</label>
    <input type="file" name="file" accept=".json,application/json" required
           class="block w-full cursor-pointer rounded-lg border border-[#e4e4e7] bg-[#f7f7f8] text-xs text-[#71717a] file:mr-2 file:cursor-pointer file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#18181b]">
    <button class="btn btn-danger w-full whitespace-nowrap">
      <i data-lucide="upload" class="h-4 w-4"></i> Impor JSON
    </button>
  </form>
</div>
    </div>
  @endcan
</div>
        </header>

        <div class="nv-content flex-1 nv-reveal">
            <div class="nv-stack">
                @if ($errors->any())
                    <div class="rounded-[10px] border border-[#be123c4d] bg-[#e11d481a] p-3 text-sm text-[#be123c]">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </main>

    @if (session('ok') || session('error'))
        <div x-data="{ s: true }" x-show="s" x-init="setTimeout(() => s = false, 8000)"
            class="nv-modal-card fixed bottom-4 right-4 z-50 flex items-center gap-3 rounded-[10px] px-4 py-3 text-sm text-white {{ session('error') ? 'bg-[#be123c]' : 'bg-[#18181b]' }}">
            <span>{{ session('error') ?? session('ok') }}</span>
            <button @click="s=false" aria-label="Tutup">✕</button>
        </div>
    @endif
{{-- Dialog konfirmasi hapus (global) --}}
<div x-data="confirmDialog()" x-on:confirm-delete.window="ask($event.detail)">
  <template x-teleport="body">
    <div x-show="show" x-cloak x-transition.opacity.duration.240ms
         x-trap.noscroll="show"
         @keydown.escape.window="cancel()"
         @click.self="cancel()"
         class="fixed inset-0 z-[110] flex items-center justify-center bg-[#18181b61] p-4 backdrop-blur-[4px]"
         role="alertdialog" aria-modal="true">
      <div class="nv-modal-card w-full max-w-sm rounded-xl bg-white p-5">
        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-rose-500/10 text-rose-700">
          <i data-lucide="trash-2" class="h-5 w-5"></i>
        </div>
        <h2 class="text-lg font-semibold" x-text="title"></h2>
        <p class="mt-1 text-sm text-[#71717a]" x-text="message"></p>
        <div class="mt-5 flex justify-end gap-2">
          <button type="button" class="btn" @click="cancel()">Batal</button>
          <button type="button" class="btn btn-danger" @click="accept()" x-text="okText"></button>
        </div>
      </div>
    </div>
  </template>
</div>
    @stack('scripts')
</body>

</html>
