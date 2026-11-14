@props(['icon' => 'inbox', 'title' => 'Tidak ada data', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-12 text-center']) }}>
  <div class="nv-icon-box mb-3"><i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i></div>
  <div class="text-sm font-semibold">{{ $title }}</div>
  @if($text)<div class="mt-0.5 text-xs text-[#71717a]">{{ $text }}</div>@endif
</div>