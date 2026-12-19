@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('subtitle', 'Riwayat aktivitas semua pengguna.')
@section('content')
<div class="mb-4 flex justify-end">
  <form method="POST" action="{{ route('logs.clear') }}" data-confirm="Hapus log yang lebih tua dari 12 bulan?" data-title="Hapus data?">
    @csrf @method('DELETE')<button class="btn btn-danger">Bersihkan log &gt; 12 bulan</button></form>
</div>
<x-panel>
  <table class="w-full">
    <thead><tr><th class="th">Waktu</th><th class="th">User</th><th class="th">Aksi</th><th class="th">Objek</th><th class="th">Deskripsi</th></tr></thead>
    <tbody>
    @forelse($logs as $l)
      <tr class="border-t border-[#efeff1]">
        <td class="td whitespace-nowrap">{{ $l->created_at->translatedFormat('d M Y H:i:s') }}</td>
        <td class="td">{{ $l->user?->username ?? 'sistem' }}</td>
        <td class="td"><span class="rounded bg-[#f1f6fb] px-2 py-0.5 text-xs font-medium">{{ $l->action }}</span></td>
        <td class="td">{{ $l->object }}</td>
        <td class="td">{{ $l->description }}</td>
      </tr>
    @empty
      <tr><td colspan="5"><x-empty icon="scroll-text" title="Belum ada log" /></td></tr>
    @endforelse
    </tbody>
  </table>
</x-panel>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection