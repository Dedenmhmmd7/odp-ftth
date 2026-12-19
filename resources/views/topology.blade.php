@extends('layouts.app')
@section('title','Topologi')
@section('subtitle','Hierarki area, PON, lantai, ODP, dan port.')
@section('content')
@include('partials.filters')
<div data-live-region>
@forelse($tree as $area => $pons)
  <div class="mb-8">
    <div class="mb-3 flex items-center gap-2 text-sm font-semibold">
      <i data-lucide="building-2" class="h-4 w-4"></i> {{ $area }}
    </div>
    @foreach($pons as $pon => $floors)
      <div class="nv-panel mb-6 p-4">
        <div class="mb-3 inline-block rounded-md bg-[#0b72bc] px-3 py-1 text-sm font-semibold text-white">{{ $pon }}</div>
        <div class="space-y-4 border-l-2 border-[#cfe0ee] pl-4">
          @foreach($floors as $lantai => $list)
            <div>
              <div class="mb-2 text-sm font-semibold text-neutral-600">Lantai {{ $lantai }}</div>
              <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($list as $o)
                  @php $usedPorts = $o->customers->pluck('port_num')->all(); @endphp
                  <a href="{{ route('odp.index', ['open' => $o->id]) }}" class="card card-link">
                    <div class="flex items-center justify-between"><span class="font-medium">{{ $o->nama }}</span>
                      <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $o->badge() }}">{{ $o->status }}</span></div>
                    <div class="text-xs text-neutral-500">{{ $o->used }}/{{ $o->capacity }} port</div>
                    <div class="mt-2 flex flex-wrap gap-1">
                      @for($p = 1; $p <= $o->capacity; $p++)
                        <span class="h-2.5 w-2.5 rounded-sm {{ in_array($p, $usedPorts) ? 'bg-[#0b72bc]' : 'bg-[#d3e2ef]' }}" title="Port {{ $p }}"></span>
                      @endfor
                    </div>
                  </a>
                @endforeach
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
@empty
  <x-panel><x-empty icon="network" title="Tidak ada ODP yang cocok" text="Ubah filter untuk melihat topologi." /></x-panel>
@endforelse
</div>
@endsection