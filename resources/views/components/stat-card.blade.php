@props(['label', 'value', 'icon' => 'activity', 'delay' => 0])
<div {{ $attributes->merge(['class' => 'card nv-reveal flex min-h-[96px] items-center justify-between gap-3']) }} style="animation-delay:{{ $delay }}ms">
  <div>
    <div class="text-[11px] font-medium text-[#71717a]">{{ $label }}</div>
    <div class="mt-1 text-[28px] font-semibold leading-none tracking-[-.03em]">{{ $value }}</div>
  </div>
  <div class="nv-icon-box"><i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i></div>
</div>