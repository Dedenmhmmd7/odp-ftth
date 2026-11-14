@props(['variant' => 'default', 'href' => null])
@php $c = ['default' => 'btn', 'dark' => 'btn btn-primary', 'danger' => 'btn btn-danger', 'icon' => 'btn !w-8 !px-0'][$variant] ?? 'btn'; @endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $c]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $c]) }}>{{ $slot }}</button>
@endif
