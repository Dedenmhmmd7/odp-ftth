<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f7fa">

    <title>@yield('title', 'ODP FTTH') | ODP FTTH</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-aiti.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --aiti-blue: #0b72bc;
            --aiti-blue-dark: #075b98;
            --aiti-orange: #ff7729;
            --aiti-ink: #102b40;
            --aiti-muted: #657789;
            --aiti-border: #e2eaf0;
            --aiti-canvas: #f4f7fa;
        }

        [x-cloak] {
            display: none !important;
        }

        body {
            background: var(--aiti-canvas);
            color: var(--aiti-ink);
            font-family: 'DM Sans', sans-serif;
        }

        #nv-sidebar {
            background: #fff;
            border-right: 1px solid var(--aiti-border);
        }

        .nv-brand-mark {
            width: 36px;
            height: 4px;
            margin: 0 auto 12px;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--aiti-blue) 0 72%, var(--aiti-orange) 72%);
        }

        .nv-page-title {
            font-family: 'Manrope', 'DM Sans', sans-serif;
        }

        .nv-topbar {
            border-top: 3px solid var(--aiti-blue);
            box-shadow: 0 4px 18px rgba(16, 43, 64, .035);
        }

        .nv-content {
            background:
                radial-gradient(600px 260px at 0% 0%, rgba(11, 114, 188, .045), transparent 70%),
                var(--aiti-canvas);
        }

        .nv-popover {
            box-shadow: 0 24px 55px -28px rgba(16, 43, 64, .35);
        }

        .nv-toast {
            box-shadow: 0 18px 40px -20px rgba(16, 43, 64, .45);
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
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

<body
    class="flex min-h-screen"
    x-data="shell()"
    :class="{ 'nav-open': open && mobile, 'nav-collapsed': !open && !mobile }"
>
    <aside id="nv-sidebar" :inert="!open" aria-label="Navigasi utama">
        <div class="mb-7 px-3 pt-2">
            <div class="w-28 text-center">
                <div class="nv-brand-mark" aria-hidden="true"></div>
                <img
                    src="{{ asset('images/logo-aiti.png') }}"
                    alt="Logo AITI"
                    class="mx-auto mb-3 h-auto w-full"
                >
                <div class="text-[17px] font-bold leading-none tracking-[-.03em] text-[#102b40]">
                    ODP FTTH
                </div>
                <div class="mt-1.5 text-[8px] font-semibold tracking-[.28em] text-[#82919d]">
                    MANAGEMENT
                </div>
            </div>
        </div>

        <div class="mb-2 px-4 text-[10px] font-semibold uppercase tracking-[.16em] text-[#9aa8b3]">
            Menu utama
        </div>

        <nav class="space-y-1" aria-label="Menu">
            @foreach ($nav as $n)
                @php
                    $isActive = request()->routeIs($n[2]);
                @endphp

                <a
                    href="{{ route($n[0]) }}"
                    @click="mobile && close()"
                    @if ($isActive) aria-current="page" @endif
                    class="nv-item {{ $isActive ? 'active' : '' }}"
                >
                    <i data-lucide="{{ $n[3] }}" aria-hidden="true"></i>
                    <span class="flex-1">{{ $n[1] }}</span>

                    @if ($n[0] === 'trash.index' && $trashCount > 0)
                        <span class="rounded-full bg-[#0b72bc] px-2 py-0.5 text-[10px] font-semibold text-white">
                            {{ $trashCount }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="mt-auto pt-6">
            <div class="rounded-2xl border border-[#e5edf2] bg-[#f8fafb] p-3">
                <div class="mb-3 flex items-center gap-3">
                    <div class="nv-avatar">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-[#18364b]">
                            {{ auth()->user()->name }}
                        </div>
                        <div class="truncate text-[11px] text-[#748594]">
                            {{ auth()->user()->roleLabel() }} · {{ auth()->user()->username }}
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn w-full">
                        <i data-lucide="log-out" class="h-4 w-4" aria-hidden="true"></i>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div id="nv-scrim" @click="close()" aria-hidden="true"></div>

    <main class="flex min-w-0 flex-1 flex-col">
        <header
            class="nv-topbar sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-[#e2eaf0] bg-white/90 px-4 py-3 backdrop-blur-lg md:px-6"
        >
            <div class="flex min-w-0 items-center gap-3">
                <button
                    id="nv-toggle"
                    type="button"
                    class="btn !h-9 !w-9 !px-0"
                    @click="toggle()"
                    aria-controls="nv-sidebar"
                    :aria-expanded="open.toString()"
                    aria-label="Buka atau tutup menu"
                >
                    <i data-lucide="panel-left" class="h-4 w-4" aria-hidden="true"></i>
                </button>

                <div class="min-w-0">
                    <div class="truncate text-[11px] text-[#82919d]">
                        ODP FTTH <span class="px-1 text-[#b4c0c9]">/</span> @yield('title')
                    </div>
                    <h1 class="nv-page-title truncate text-[18px] font-bold leading-tight tracking-[-.03em] text-[#102b40]">
                        @yield('title')
                    </h1>
                    @hasSection('subtitle')
                        <p class="mt-0.5 truncate text-xs text-[#748594]">
                            @yield('subtitle')
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @can('super')
                    <div
                        class="relative"
                        x-data="{ menu: false }"
                        @keydown.escape.window="menu = false"
                        @click.outside="menu = false"
                    >
                        <button
                            type="button"
                            class="btn"
                            @click="menu = !menu"
                            aria-haspopup="true"
                            x-bind:aria-expanded="menu.toString()"
                        >
                            <i data-lucide="database-backup" class="h-4 w-4" aria-hidden="true"></i>
                            <span class="hidden sm:inline">Backup</span>
                        </button>

                        <div
                            x-show="menu"
                            x-cloak
                            x-transition.opacity.duration.180ms
                            style="width: 300px; max-width: calc(100vw - 32px)"
                            class="nv-popover absolute right-0 top-full z-50 mt-2 rounded-2xl border border-[#e2eaf0] bg-white p-4"
                        >
                            <div class="text-sm font-bold text-[#18364b]">Backup &amp; Restore</div>
                            <p class="mb-4 mt-1 text-xs leading-relaxed text-[#748594]">
                                Unduh cadangan atau pulihkan data dari berkas JSON.
                            </p>

                            <a href="{{ route('export.json') }}" class="btn w-full">
                                <i data-lucide="download" class="h-4 w-4" aria-hidden="true"></i>
                                Ekspor JSON
                            </a>

                            <div class="my-4 border-t border-[#edf1f4]"></div>

                            <form
                                method="POST"
                                action="{{ route('import') }}"
                                enctype="multipart/form-data"
                                class="space-y-2.5"
                                data-confirm="Data saat ini akan DIGANTI oleh isi berkas. Snapshot dibuat otomatis. Lanjutkan?"
                                data-title="Impor data?"
                                data-ok="Impor"
                            >
                                @csrf

                                <label for="backup-file" class="lbl">Berkas JSON</label>
                                <input
                                    id="backup-file"
                                    type="file"
                                    name="file"
                                    accept=".json,application/json"
                                    required
                                    class="block w-full cursor-pointer rounded-xl border border-[#e2eaf0] bg-[#f8fafb] text-xs text-[#748594] file:mr-2 file:cursor-pointer file:border-0 file:bg-white file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#344d60]"
                                >

                                <button type="submit" class="btn btn-danger w-full">
                                    <i data-lucide="upload" class="h-4 w-4" aria-hidden="true"></i>
                                    Impor JSON
                                </button>
                            </form>
                        </div>
                    </div>
                @endcan
            </div>
        </header>

        <div class="nv-content nv-reveal flex-1">
            <div class="nv-stack">
                @if ($errors->any())
                    <div
                        class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"
                        role="alert"
                    >
                        <div class="mb-1 font-semibold">Periksa kembali data berikut:</div>
                        <ul class="list-disc space-y-1 pl-5">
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
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 8000)"
            x-transition.opacity.duration.200ms
            role="status"
            class="nv-toast fixed bottom-4 right-4 z-50 flex max-w-[calc(100vw-32px)] items-center gap-3 rounded-2xl px-4 py-3 text-sm font-medium text-white {{ session('error') ? 'bg-[#be123c]' : 'bg-[#0b72bc]' }}"
        >
            <span>{{ session('error') ?? session('ok') }}</span>
            <button
                type="button"
                @click="show = false"
                aria-label="Tutup notifikasi"
                class="ml-1 rounded-md px-1 text-white/80 transition hover:text-white"
            >
                ×
            </button>
        </div>
    @endif

    {{-- Dialog konfirmasi hapus global --}}
    <div x-data="confirmDialog()" x-on:confirm-delete.window="ask($event.detail)">
        <template x-teleport="body">
            <div
                x-show="show"
                x-cloak
                x-transition.opacity.duration.200ms
                x-trap.noscroll="show"
                @keydown.escape.window="cancel()"
                @click.self="cancel()"
                class="fixed inset-0 z-[110] flex items-center justify-center bg-[#102b40]/40 p-4 backdrop-blur-[3px]"
                role="alertdialog"
                aria-modal="true"
            >
                <div class="nv-modal-card w-full max-w-sm rounded-2xl border border-[#e5edf2] bg-white p-5 shadow-2xl">
                    <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-rose-50 text-rose-700">
                        <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                    </div>

                    <h2 class="text-lg font-bold tracking-tight text-[#18364b]" x-text="title"></h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#748594]" x-text="message"></p>

                    <div class="mt-6 flex justify-end gap-2">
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