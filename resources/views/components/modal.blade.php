@props(['show' => 'open', 'title' => null, 'heading' => null, 'max' => 'max-w-lg'])
<template x-teleport="body">
  <div x-show="{{ $show }}" x-cloak x-transition.opacity.duration.240ms
       x-trap.noscroll="{{ $show }}"
       @keydown.escape.window="{{ $show }} = false"
       @click.self="{{ $show }} = false"
       class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0f2a3d61] p-4 backdrop-blur-[4px]"
       role="dialog" aria-modal="true">
    <div class="nv-modal-card max-h-[90vh] w-full {{ $max }} overflow-y-auto rounded-xl bg-white p-5">
      <div class="mb-4 flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold" @if($heading) x-text="{{ $heading }}" @endif>{{ $title }}</h2>
        <button type="button" class="btn !w-8 !px-0" @click="{{ $show }} = false" aria-label="Tutup">✕</button>
      </div>
      {{ $slot }}
    </div>
  </div>
</template>