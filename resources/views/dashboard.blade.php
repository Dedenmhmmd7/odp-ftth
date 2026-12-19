@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan kapasitas dan pemakaian port ODP.')

@section('content')
    @include('partials.filters')

    @php
        $icons = [
            'Area' => 'building-2',
            'PON' => 'network',
            'Lantai' => 'layers',
            'ODP' => 'server',
            'Port Terpakai' => 'plug-zap',
            'Port Tersedia' => 'plug',
            'Pelanggan' => 'users',
        ];

        $labels = [
            'Area' => 'Total Area',
            'PON' => 'Total PON',
            'Lantai' => 'Total Lantai',
            'ODP' => 'Total ODP',
            'Pelanggan' => 'Total Pelanggan',
        ];
    @endphp

    <div data-live-region class="space-y-7">
        <section aria-label="Ringkasan kapasitas">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-neutral-900">Ringkasan kapasitas</h2>
                    <p class="mt-1 text-xs text-neutral-500">Ikhtisar infrastruktur dan pemakaian saat ini.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($kpi as $label => $val)
                    <x-stat-card
                        :label="$labels[$label] ?? $label"
                        :value="number_format($val)"
                        :icon="$icons[$label] ?? 'chart-no-axes-column-increasing'"
                        :delay="$loop->index * 24"
                    />
                @endforeach
            </div>
        </section>

        <section aria-labelledby="odp-preview-heading">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="odp-preview-heading" class="text-base font-semibold tracking-tight text-neutral-900">
                        Pratinjau ODP
                    </h2>
                    <p class="mt-1 text-xs text-neutral-500">Status dan kapasitas port pada ODP yang ditampilkan.</p>
                </div>

                @if ($total > 24)
                    <span class="rounded-full border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-600">
                        24 dari {{ number_format($total) }} ODP
                    </span>
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($odps as $o)
                    <a
                        href="{{ route('odp.show', $o) }}"
                        class="card card-link group rounded-2xl border border-neutral-200 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#0b72bc]/40 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0b72bc] focus-visible:ring-offset-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-medium text-neutral-500">
                                    {{ $o->pon }} <span aria-hidden="true">·</span>
                                    Lantai {{ $o->lantai }}
                                    @if ($o->area)
                                        <span aria-hidden="true">·</span> {{ $o->area }}
                                    @endif
                                </p>
                                <h3 class="mt-1 truncate text-sm font-semibold text-neutral-900 group-hover:text-[#0b72bc]">
                                    {{ $o->nama }}
                                </h3>
                            </div>

                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $o->badge() }}">
                                {{ $o->status }}
                            </span>
                        </div>

                        <p class="mt-2 truncate text-sm text-neutral-600">{{ $o->lokasi }}</p>

                        <div class="mt-4">
                            <div
                                class="h-2 overflow-hidden rounded-full bg-neutral-100"
                                role="progressbar"
                                aria-label="Pemakaian port {{ $o->nama }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ min(100, max(0, (int) $o->percent)) }}"
                            >
                                <div
                                    class="h-full rounded-full bg-[#0b72bc] transition-all duration-300"
                                    style="width: {{ min(100, max(0, (int) $o->percent)) }}%"
                                ></div>
                            </div>

                            <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-neutral-700">
                                    {{ number_format($o->used) }} / {{ number_format($o->capacity) }} port
                                </span>
                                <span class="text-neutral-500">{{ number_format($o->percent) }}% terpakai</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <x-empty
                        class="col-span-full"
                        icon="server"
                        title="Tidak ada ODP ditemukan"
                        text="Ubah filter untuk melihat data lain."
                    />
                @endforelse
            </div>
        </section>
    </div>
@endsection