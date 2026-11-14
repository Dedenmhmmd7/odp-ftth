@extends('layouts.app')
@section('title', 'Recycle Bin')
@section('subtitle', 'Item terhapus yang masih bisa dipulihkan.')
@section('content')
<p class="mb-4 text-sm text-[#71717a]">Item di recycle bin dihapus permanen otomatis setelah {{ config('odp.trash_days') }} hari.</p>
<div class="mb-4 flex justify-end">
  <form method="POST" action="{{ route('trash.empty') }}" data-confirm="Hapus PERMANEN semua item di recycle bin?" data-title="Hapus permanen?">
    @csrf @method('DELETE')<button class="btn btn-danger">Kosongkan recycle bin</button></form>
</div>

<h2 class="mb-2 font-semibold">ODP terhapus</h2>
<x-panel class="mb-8">
  <table class="w-full">
    <thead><tr><th class="th">ODP</th><th class="th">Lokasi</th><th class="th">Pelanggan terbawa</th><th class="th">Dihapus</th><th class="th text-right">Aksi</th></tr></thead>
    <tbody>
    @forelse($odps as $o)
      <tr class="border-t border-[#efeff1]">
        <td class="td font-medium">{{ $o->nama }}</td>
        <td class="td">{{ $o->lokasi }}</td>
        <td class="td">{{ $o->carried_count }}</td>
        <td class="td whitespace-nowrap">{{ $o->deleted_at->translatedFormat('d M Y H:i') }}</td>
        <td class="td">
          <div class="flex justify-end gap-1">
            <form method="POST" action="{{ route('trash.restore', ['odp', $o->id]) }}">@csrf<button class="btn">Pulihkan</button></form>
            <form method="POST" action="{{ route('trash.destroy', ['odp', $o->id]) }}" data-confirm="Hapus permanen?" data-title="Hapus permanen?">@csrf @method('DELETE')<button class="btn btn-danger">Hapus permanen</button></form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="5"><x-empty icon="trash-2" title="Tidak ada ODP terhapus" /></td></tr>
    @endforelse
    </tbody>
  </table>
</x-panel>

<h2 class="mb-2 font-semibold">Pelanggan terhapus</h2>
<x-panel>
  <table class="w-full">
    <thead><tr><th class="th">Nama</th><th class="th">ODP / Port</th><th class="th">Dihapus</th><th class="th text-right">Aksi</th></tr></thead>
    <tbody>
    @forelse($customers as $c)
      <tr class="border-t border-[#efeff1]">
        <td class="td font-medium">{{ $c->name }} <span class="text-xs text-[#71717a]">{{ $c->customer_code }}</span></td>
        <td class="td">{{ $c->odp?->nama }} / {{ $c->port_num }}</td>
        <td class="td whitespace-nowrap">{{ $c->deleted_at->translatedFormat('d M Y H:i') }}</td>
        <td class="td">
          <div class="flex justify-end gap-1">
            <form method="POST" action="{{ route('trash.restore', ['customer', $c->id]) }}">@csrf<button class="btn">Pulihkan</button></form>
            <form method="POST" action="{{ route('trash.destroy', ['customer', $c->id]) }}" data-confirm="Hapus permanen?" data-title="Hapus permanen?">@csrf @method('DELETE')<button class="btn btn-danger">Hapus permanen</button></form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="4"><x-empty icon="trash-2" title="Tidak ada pelanggan terhapus" /></td></tr>
    @endforelse
    </tbody>
  </table>
</x-panel>
@endsection