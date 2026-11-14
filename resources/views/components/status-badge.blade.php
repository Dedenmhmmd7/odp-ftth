@props(['status'])
@php
    $map = [
        'ACTIVE' => ['check-circle-2', 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700'],
        'MAINTENANCE' => ['wrench', 'border-amber-500/30 bg-amber-500/10 text-amber-700'],
        'FAULT' => ['alert-triangle', 'border-rose-500/30 bg-rose-500/10 text-rose-700'],
        'OFFLINE' => ['power-off', 'border-slate-500/30 bg-slate-500/10 text-zinc-600'],
        'EMPTY' => ['circle-dashed', 'border-slate-500/30 bg-slate-500/10 text-zinc-600'],
    ];
    [$icon, $cls] = $map[$status] ?? ['circle', 'border-slate-500/30 bg-slate-500/10 text-zinc-600'];
@endphp
<span
    {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-medium $cls"]) }}>
    <i data-lucide="{{ $icon }}" class="h-3 w-3"></i>{{ $status }}
</span>
