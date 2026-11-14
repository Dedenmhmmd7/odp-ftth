@extends('layouts.app')
@section('title', 'Topologi')
@section('subtitle', 'Hierarki PON, lantai, ODP, dan port.')
@section('content')
    @include('partials.filters')
    @forelse($tree as $pon => $floors)
        <div class="mb-6 rounded-xl border border-neutral-300 p-4">
            <div class="mb-3 inline-block rounded-md bg-neutral-900 px-3 py-1 text-sm font-semibold text-white">
                {{ $pon }}</div>
            <div class="space-y-4 border-l-2 border-neutral-200 pl-4">
                @foreach ($floors as $lantai => $list)
                    <div>
                        <div class="mb-2 text-sm font-semibold text-neutral-600">Lantai {{ $lantai }}</div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            @foreach ($list as $o)
                                @php $usedPorts = $o->customers->pluck('port_num')->all(); @endphp
                                <a href="{{ route('odp.show', $o) }}" class="card card-link">
                                    <div class="flex items-center justify-between"><span
                                            class="font-medium">{{ $o->nama }}</span>
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $o->badge() }}">{{ $o->status }}</span>
                                    </div>
                                    <div class="text-xs text-neutral-500">{{ $o->used }}/{{ $o->capacity }} port</div>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @for ($p = 1; $p <= $o->capacity; $p++)
                                            <span
                                                class="h-2.5 w-2.5 rounded-sm {{ in_array($p, $usedPorts) ? 'bg-neutral-900' : 'bg-neutral-200' }}"
                                                title="Port {{ $p }}"></span>
                                        @endfor
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <x-panel><x-empty icon="network" title="Tidak ada ODP yang cocok" text="Ubah filter untuk melihat topologi." /></x-panel>
    @endforelse
@endsection
