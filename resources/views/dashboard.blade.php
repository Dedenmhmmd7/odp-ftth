@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan kapasitas dan pemakaian port ODP.')
@section('content')
    @include('partials.filters')

    @php
        $icons = [
            'PON' => 'network',
            'Lantai' => 'layers',
            'ODP' => 'server',
            'Port Terpakai' => 'plug-zap',
            'Port Tersedia' => 'plug',
            'Pelanggan' => 'users',
        ];
        $labels = [
            'PON' => 'Total PON',
            'Lantai' => 'Total Lantai',
            'ODP' => 'Total ODP',
            'Pelanggan' => 'Total Pelanggan',
        ];
    @endphp
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-6">
        @foreach ($kpi as $label => $val)
            <x-stat-card :label="$labels[$label] ?? $label" :value="number_format($val)" :icon="$icons[$label]" :delay="$loop->index * 24" />
        @endforeach
    </div>

    <h2 class="mb-2 text-sm font-semibold text-neutral-600">Pratinjau ODP @if ($total > 24)
            <span class="font-normal">(24 dari {{ $total }})</span>
        @endif
    </h2>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($odps as $o)
            <a href="{{ route('odp.show', $o) }}" class="card card-link">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs text-neutral-500">{{ $o->pon }} · Lantai {{ $o->lantai }}</div>
                        <div class="font-semibold">{{ $o->nama }}</div>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $o->badge() }}">{{ $o->status }}</span>
                </div>
                <div class="mt-1 text-sm text-neutral-600">{{ $o->lokasi }}</div>
                <div class="mt-3 h-1.5 rounded bg-neutral-100">
                    <div class="h-1.5 rounded bg-neutral-900" style="width:{{ $o->percent }}%"></div>
                </div>
                <div class="mt-1 text-xs text-neutral-500">{{ $o->used }}/{{ $o->capacity }} port terpakai</div>
            </a>
        @empty
            <x-empty class="col-span-full" icon="server" title="Tidak ada ODP ditemukan" text="Ubah filter untuk melihat data lain." />
        @endforelse
    </div>
@endsection