@extends('layouts.app')
@section('title', 'Pelanggan')
@section('subtitle', 'Daftar pelanggan dan port yang digunakan.')
@section('content')
@php
  $canCust = auth()->user()->can('cust');
  $mode = old('_mode');
  if ($mode) {
    $init = ['open'=>true,'mode'=>$mode,'id'=>old('_id'),'f'=>['odp_id'=>old('odp_id'),'port_num'=>old('port_num'),'customer_code'=>old('customer_code',''),'name'=>old('name',''),'service_number'=>old('service_number',''),'remarks'=>old('remarks','')]];
  } elseif (request('odp') && $canCust) {
    $init = ['open'=>true,'mode'=>'create','id'=>null,'f'=>['odp_id'=>(int)request('odp'),'port_num'=>(int)request('port'),'customer_code'=>'','name'=>'','service_number'=>'','remarks'=>'']];
  } else {
    $init = ['open'=>false,'mode'=>'create','id'=>null,'f'=>['odp_id'=>'','port_num'=>'','customer_code'=>'','name'=>'','service_number'=>'','remarks'=>'']];
  }
@endphp

<div x-data="custPage(@js($init), @js($odpData), '{{ route('customers.store') }}', '{{ url('customers') }}')">
  <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
    <div class="flex-1">@include('partials.filters')</div>
    @if($canCust)<button type="button" class="btn btn-primary" @click="create()">+ Tambah pelanggan</button>@endif
  </div>
<div data-live-region>
  <x-panel>
    <table class="w-full">
      <thead><tr><th class="th">Nama</th><th class="th">Kode</th><th class="th">No. Layanan</th><th class="th">ODP</th><th class="th">Port</th><th class="th">Keterangan</th><th class="th text-right">Aksi</th></tr></thead>
      <tbody>
      @forelse($customers as $c)
        <tr class="border-t border-[#efeff1]">
          <td class="td font-medium">{{ $c->name }}</td>
          <td class="td">{{ $c->customer_code }}</td>
          <td class="td">{{ $c->service_number }}</td>
          <td class="td">{{ $c->odp?->nama }}@if($c->odp?->area)<div class="text-xs text-[#71717a]">{{ $c->odp->area }}</div>@endif</td>
          <td class="td">{{ $c->port_num }}</td>
          <td class="td">{{ $c->remarks }}</td>
          <td class="td">
            <div class="flex justify-end gap-1">
              @if($canCust)
                <button type="button" class="btn" @click="edit(@js($c->only(['id','odp_id','port_num','customer_code','name','service_number','remarks'])))">Ubah</button>
                <form method="POST" action="{{ route('customers.destroy', $c) }}" data-confirm="Hapus {{ $c->name }}?" data-title="Hapus data?">
                  @csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="7"><x-empty icon="users" title="Belum ada pelanggan" text="Tambahkan pelanggan atau ubah filter." /></td></tr>
      @endforelse
      </tbody>
    </table>
  </x-panel>
  <div class="mt-3">{{ $customers->links() }}</div>
</div>
  @if($canCust)
  <x-modal show="open" heading="mode==='edit' ? 'Ubah pelanggan' : 'Tambah pelanggan'">
    <form method="POST" x-bind:action="action" class="space-y-3">
      @csrf
      <input type="hidden" name="_method" x-bind:value="mode==='edit' ? 'PUT' : 'POST'">
      <input type="hidden" name="_mode" x-bind:value="mode">
      <input type="hidden" name="_id" x-bind:value="id">
      <div><label class="lbl">ODP</label>
        <select name="odp_id" x-model="f.odp_id" @change="f.port_num=''" class="input" required>
          <option value="">— pilih ODP —</option>
          <template x-for="o in odps" x-bind:key="o.id"><option x-bind:value="o.id" x-text="o.nama + (o.area ? ' — ' + o.area : '')"></option></template>
        </select></div>
      <div><label class="lbl">Port (hanya yang kosong)</label>
        <select name="port_num" x-model="f.port_num" class="input" required>
          <option value="">— pilih port —</option>
          <template x-for="p in freePorts" x-bind:key="p"><option x-bind:value="p" x-text="'Port ' + p"></option></template>
        </select></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="lbl">Kode pelanggan</label><input name="customer_code" x-model="f.customer_code" class="input" placeholder="CUST-001" required></div>
        <div><label class="lbl">No. layanan</label><input name="service_number" x-model="f.service_number" class="input" required></div>
      </div>
      <div><label class="lbl">Nama</label><input name="name" x-model="f.name" class="input" required></div>
      <div><label class="lbl">Keterangan</label><textarea name="remarks" x-model="f.remarks" rows="2" class="input"></textarea></div>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn" @click="open=false">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </x-modal>
  @endif
</div>

@push('scripts')
<script>
function custPage(init, odps, storeUrl, baseUrl) {
  return {
    open: init.open, mode: init.mode, id: init.id, f: init.f, odps,
    get action() { return this.mode === 'create' ? storeUrl : baseUrl + '/' + this.id; },
    get freePorts() {
      const o = this.odps.find(x => x.id == this.f.odp_id);
      if (!o) return [];
      const used = o.used || {}, out = [];
      for (let p = 1; p <= o.capacity; p++) {
        const owner = used[p];
        if (!owner || (this.mode === 'edit' && owner == this.id)) out.push(p);
      }
      return out;
    },
    create() { this.mode = 'create'; this.id = null;
      this.f = {odp_id:'', port_num:'', customer_code:'', name:'', service_number:'', remarks:''}; this.open = true; },
    edit(c) { this.mode = 'edit'; this.id = c.id; this.f = {...c, remarks: c.remarks || ''}; this.open = true; }
  };
}
</script>
@endpush
@endsection