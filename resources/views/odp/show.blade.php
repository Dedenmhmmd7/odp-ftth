@extends('layouts.app')
@section('title', $odp->nama)
@section('subtitle', $odp->pon . ' · Lantai ' . $odp->lantai . ' · ' . $odp->used . '/' . $odp->capacity . ' port terpakai')
@section('content')

<div class="flex flex-wrap items-center justify-between gap-2">
  <a href="{{ route('odp.index') }}" class="btn">
    <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar ODP
  </a>
  <a href="{{ route('odp.index', ['open' => $odp->id]) }}" class="btn">
    <i data-lucide="maximize-2" class="h-4 w-4"></i> Buka sebagai modal
  </a>
</div>

<x-panel>
  <div class="grid gap-4 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
    <div><div class="lbl">PON / Lantai</div>{{ $odp->pon }} / {{ $odp->lantai }}</div>
    <div><div class="lbl">Lokasi</div>{{ $odp->lokasi ?: '—' }}</div>
    <div><div class="lbl">Status</div><x-status-badge :status="$odp->status" /></div>
    <div><div class="lbl">Splitter</div>{{ $odp->splitter1_ratio }} + {{ $odp->splitter2_ratio }} = {{ $odp->capacity }} port</div>
    <div><div class="lbl">Terpakai</div>{{ $odp->used }} ({{ $odp->percent }}%)</div>
    <div><div class="lbl">Tersedia</div>{{ $odp->free }}</div>
    <div class="sm:col-span-2">
      <div class="lbl">Pemakaian port</div>
      <div class="nv-bar mt-2"><span class="{{ $odp->percent >= 90 ? 'bg-rose-500' : ($odp->percent >= 70 ? 'bg-amber-500' : 'bg-[#18181b]') }}" style="width:{{ $odp->percent }}%"></span></div>
    </div>
  </div>
</x-panel>

<div>
  <h2 class="mb-3 font-semibold">Port</h2>
  <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @for($p = 1; $p <= $odp->capacity; $p++)
      @php $c = $ports->get($p); @endphp
      <div class="rounded-[10px] border p-3 {{ $c ? 'border-emerald-500/30 bg-emerald-500/10' : 'border-[#e4e4e7] bg-[#f7f7f8]' }}">
        <div class="text-xs font-semibold">Port {{ $p }}</div>
        @if($c)
          <div class="mt-1 truncate text-sm font-medium">{{ $c->name }}</div>
          <div class="truncate text-xs text-[#52525b]">{{ $c->customer_code }} · {{ $c->service_number }}</div>
        @else
          <div class="mt-1 text-sm text-[#71717a]">Kosong</div>
          @can('cust')
            <a class="btn mt-2 w-full !h-7 text-xs" href="{{ route('customers.index', ['odp' => $odp->id, 'port' => $p]) }}">Hubungkan pelanggan</a>
          @endcan
        @endif
      </div>
    @endfor
  </div>
</div>
@endsection