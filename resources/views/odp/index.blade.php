@extends('layouts.app')
@section('title', 'ODP')
@section('subtitle', 'Kelola ODP, splitter, dan urutan per PON dan lantai.')
@section('content')
@php
  $mode = old('_mode');
  $areas = \App\Models\Area::names();
  $canOdp = auth()->user()->can('odp');
  $init = [
    'open' => (bool) $mode, 'mode' => $mode ?: 'create', 'id' => old('_id'),
    'detail' => request('open') ? (int) request('open') : null,
    'areaOpen' => (bool) (old('_area_form') || session('area_open')),
    'f' => [
      'pon' => old('pon',''), 'lantai' => old('lantai',1), 'nomor_odp' => old('nomor_odp',''),
      'nama' => old('nama',''), 'area' => old('area',''),
      'lokasi' => old('lokasi',''), 'status' => old('status','ACTIVE'),
      'splitter1_ratio' => old('splitter1_ratio','1:8'), 'splitter2_ratio' => old('splitter2_ratio','1:8'),
    ],
  ];
@endphp

<div x-data="odpPage(@js($init), @js($groupMax), '{{ route('odp.store') }}', '{{ url('odp') }}', @js($detail))"
     @odp-details.window="details = {...details, ...$event.detail}">
  <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
    <div class="flex-1">@include('partials.filters')</div>
    <div class="flex gap-2">
          @can('super')
          <button type="button" class="btn" @click="areaOpen = true"><i data-lucide="building-2" class="h-4 w-4"></i> Kelola Area</button>
        @endcan
<a href="{{ route('export.xlsx', request()->query()) }}" data-live-link="{{ route('export.xlsx') }}" class="btn"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Ekspor Excel</a>
      @if($canOdp)<button type="button" class="btn btn-primary" @click="create()">+ Tambah ODP</button>@endif
    </div>
  </div>
  <div data-live-region>
  @forelse($odps->getCollection()->groupBy(fn($o) => ($o->area ?? '').'|'.$o->pon.'|'.$o->lantai) as $group)
    <x-panel class="mb-6">
      <div class="border-b border-[#e4e4e7] bg-[#f1f6fb] px-3 py-2 text-sm font-semibold">{{ $group->first()->area ?: 'Tanpa area' }} · {{ $group->first()->pon }} · Lantai {{ $group->first()->lantai }}</div>
      <table class="w-full">
        <thead><tr><th class="th">No</th><th class="th">Nama</th><th class="th">Area</th><th class="th">Lokasi</th><th class="th">Splitter</th><th class="th">Port</th><th class="th">Status</th><th class="th text-right">Aksi</th></tr></thead>
        <tbody class="{{ $canOdp ? 'sortable' : '' }}" data-url="{{ route('odp.reorder') }}">
        @foreach($group as $o)
          <tr class="border-t border-[#efeff1]" data-id="{{ $o->id }}">
            <td class="td text-[#71717a]">@if($canOdp)<span class="handle cursor-grab select-none" title="Seret">⋮⋮</span>@endif {{ $o->urutan }}</td>
            <td class="td font-medium">{{ $o->nama }}</td>
            <td class="td">{{ $o->area ?: '—' }}</td>
            <td class="td">{{ $o->lokasi }}</td>
            <td class="td">{{ $o->splitter1_ratio }} + {{ $o->splitter2_ratio }}</td>
            <td class="td">{{ $o->used }}/{{ $o->capacity }}</td>
            <td class="td"><x-status-badge :status="$o->status" /></td>
            <td class="td">
              <div class="flex justify-end gap-1">
                <button type="button" class="btn" @click="showDetail({{ $o->id }})">Detail</button>
                @if($canOdp)
                  <form method="POST" action="{{ route('odp.move', $o) }}">@csrf<input type="hidden" name="direction" value="up"><button class="btn !w-8 !px-0" title="Naik">↑</button></form>
                  <form method="POST" action="{{ route('odp.move', $o) }}">@csrf<input type="hidden" name="direction" value="down"><button class="btn !w-8 !px-0" title="Turun">↓</button></form>
                  <button type="button" class="btn" @click="edit(@js($o->only(['id','pon','lantai','nomor_odp','nama','area','lokasi','status','splitter1_ratio','splitter2_ratio'])))">Ubah</button>
                  <form method="POST" action="{{ route('odp.destroy', $o) }}" data-confirm="Pindahkan {{ $o->nama }} beserta {{ $o->used }} pelanggan ke recycle bin?" data-title="Hapus data?">
                    @csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
                @endif
              </div>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </x-panel>
  @empty
    <x-panel><x-empty icon="server" title="Tidak ada ODP ditemukan" text="Ubah filter atau tambahkan ODP baru." /></x-panel>
  @endforelse

  {{ $odps->links() }}
  <script type="application/json" data-details>{!! json_encode($detail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</div>
  {{-- Modal detail ODP --}}
  <template x-teleport="body">
    <div x-show="dOpen" x-cloak x-transition.opacity.duration.240ms
         x-trap.noscroll="dOpen"
         @keydown.escape.window="dOpen = false"
         @click.self="dOpen = false"
         class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0f2a3d61] p-4 backdrop-blur-[4px]"
         role="dialog" aria-modal="true">
      <div class="nv-modal-card max-h-[92vh] w-full max-w-[1000px] overflow-y-auto rounded-xl bg-white">
        <template x-if="d">
          <div>
            <div class="flex items-center justify-between gap-3 border-b border-[#e4e4e7] bg-[#f1f6fb] px-6 py-5">
              <div class="flex min-w-0 items-center gap-4">
                <div class="flex h-11 w-11 flex-none items-center justify-center rounded-[10px] bg-[#0b72bc1a] text-[#0b72bc]">
                  <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                </div>
                <div class="min-w-0">
                  <h2 class="truncate text-xl font-semibold tracking-[-.015em]" x-text="d.nama"></h2>
                  <p class="text-sm text-[#52525b]">Informasi lengkap port dan pelanggan</p>
                </div>
              </div>
              <button type="button" class="btn !w-8 !px-0" @click="dOpen = false" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
              </button>
            </div>

            <div class="space-y-6 p-6">
              <div class="grid gap-4 rounded-[10px] border border-[#e4e4e7] bg-[#f1f6fb] p-5 sm:grid-cols-2 lg:grid-cols-5">
                <div><div class="text-sm text-[#71717a]">PON / Lantai</div>
                  <div class="mt-1 font-semibold" x-text="d.pon + ' / Lantai ' + d.lantai"></div></div>
                <div><div class="text-sm text-[#71717a]">Area</div>
                  <div class="mt-1 font-semibold" x-text="d.area || '—'"></div></div>
                <div><div class="text-sm text-[#71717a]">Lokasi</div>
                  <div class="mt-1 font-semibold" x-text="d.lokasi || '—'"></div></div>
                <div><div class="text-sm text-[#71717a]">Status ODP</div>
                  <span class="mt-1 inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold tracking-wide" x-bind:class="d.badge" x-text="d.status"></span></div>
                <div><div class="text-sm text-[#71717a]">Splitter Ratios</div>
                  <div class="mt-1 font-semibold" x-text="'S1: ' + d.s1 + ' | S2: ' + d.s2"></div></div>
              </div>

              <div>
                <div class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-[#52525b]">
                  <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></svg>
                  Visualisasi Port Splitter
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                  <template x-for="p in d.capacity" x-bind:key="p">
                    <div class="rounded-[10px] border px-3 py-2.5"
                         x-bind:class="d.ports[p] ? 'border-emerald-500/30 bg-emerald-500/10' : 'border-[#e4e4e7] bg-[#f1f6fb]'"
                         x-bind:title="d.ports[p] ? d.ports[p].name : 'Port kosong'">
                      <div class="flex items-center justify-between text-xs text-[#52525b]">
                        <span x-text="'P' + p"></span>
                        <span class="h-2 w-2 rounded-full" x-bind:class="d.ports[p] ? 'bg-emerald-600' : 'bg-[#d4d4d8]'"></span>
                      </div>
                      <div class="mt-1 truncate text-center text-sm font-semibold"
                           x-bind:class="d.ports[p] ? 'text-emerald-700' : 'text-[#71717a]'"
                           x-text="d.ports[p] ? d.ports[p].name : 'AVAILABLE'"></div>
                    </div>
                  </template>
                </div>
              </div>

              <div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                  <div class="flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-[#52525b]">
                    <svg class="h-4 w-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Daftar Pelanggan Terhubung
                  </div>
                  @can('cust')
                    <template x-if="d.free > 0">
                      <a class="inline-flex items-center gap-1 text-sm font-medium text-[#0b72bc] hover:underline" x-bind:href="d.add_url + '&port=' + firstFree">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        Hubungkan Pelanggan Baru
                      </a>
                    </template>
                  @endcan
                </div>

                <div class="overflow-x-auto rounded-[10px] border border-[#e4e4e7] bg-[#f1f6fb]">
                  <table class="w-full min-w-[640px] text-sm">
                    <thead>
                      <tr>
                        <th class="th">Port</th><th class="th">ID Pelanggan</th><th class="th">Nama</th>
                        <th class="th">No. Layanan</th><th class="th">Status</th><th class="th text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      <template x-for="c in d.customers" x-bind:key="c.id">
                        <tr class="border-t border-[#e4e4e7] bg-white">
                          <td class="td font-mono font-bold" x-text="'Port ' + c.port"></td>
                          <td class="td font-mono text-[#52525b]" x-text="c.code"></td>
                          <td class="td font-semibold" x-text="c.name"></td>
                          <td class="td font-mono text-[#52525b]" x-text="c.svc"></td>
                          <td class="td"><span class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-700">USED</span></td>
                          <td class="td">
                            <div class="flex justify-end">
                              @can('cust')
                                <form method="POST" x-bind:action="c.destroy_url"
                                      x-bind:data-confirm="'Putuskan ' + c.name + ' dari port ' + c.port + '? Pelanggan dipindahkan ke recycle bin.'"
                                      data-title="Putuskan pelanggan?" data-ok="Putuskan">
                                  @csrf @method('DELETE')
                                  <button class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-rose-700 transition-colors duration-[120ms] hover:bg-rose-500/10" title="Putuskan dari port" aria-label="Putuskan pelanggan">
                                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18.84 12.25 1.72-1.71h-.02a5.004 5.004 0 0 0-.12-7.07 5.006 5.006 0 0 0-6.95 0l-1.72 1.71"/><path d="m5.17 11.75-1.71 1.71a5.004 5.004 0 0 0 .12 7.07 5.006 5.006 0 0 0 6.95 0l1.71-1.71"/><line x1="8" x2="8" y1="2" y2="5"/><line x1="2" x2="5" y1="8" y2="8"/><line x1="16" x2="16" y1="19" y2="22"/><line x1="19" x2="22" y1="16" y2="16"/></svg>
                                  </button>
                                </form>
                              @endcan
                            </div>
                          </td>
                        </tr>
                      </template>
                      <template x-if="d.customers.length === 0">
                        <tr class="border-t border-[#e4e4e7] bg-white"><td colspan="6" class="td py-8 text-center text-[#71717a]">Belum ada pelanggan terhubung.</td></tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="flex justify-end">
                <a class="btn" x-bind:href="d.show_url">Buka halaman penuh</a>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </template>

  @can('super')
{{-- Modal Kelola Area (Super Admin) --}}
<x-modal show="areaOpen" title="Kelola Area" max="max-w-md">
  <p class="mb-4 text-sm text-[#52525b]">Area yang masih dipakai ODP tidak bisa dihapus.</p>

  <form method="POST" action="{{ route('areas.store') }}" class="mb-5 flex gap-2">
    @csrf
    <input type="hidden" name="_area_form" value="1">
    <input name="name" maxlength="60" class="input" placeholder="Nama area baru" autocomplete="off" required>
    <button type="submit" class="btn btn-primary whitespace-nowrap">+ Tambah</button>
  </form>

  <div class="space-y-2">
    @forelse($areaList as $a)
      @php $pakai = $areaUse[$a->name] ?? 0; @endphp
      <div class="rounded-[10px] border border-[#e4e4e7] p-3" x-data="{ edit: false }">
        <div x-show="!edit" class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="truncate font-medium">{{ $a->name }}</div>
            <div class="text-xs text-[#71717a]">{{ $pakai }} ODP</div>
          </div>
          <div class="flex gap-1">
            <button type="button" class="btn" @click="edit = true">Ubah</button>
            <form method="POST" action="{{ route('areas.destroy', $a) }}" data-confirm="Hapus area {{ $a->name }}?" data-title="Hapus area?">
              @csrf @method('DELETE')
              <input type="hidden" name="_area_form" value="1">
              <button class="btn btn-danger disabled:cursor-not-allowed disabled:opacity-50" {{ $pakai > 0 ? 'disabled' : '' }} title="{{ $pakai > 0 ? 'Masih dipakai ODP' : 'Hapus area' }}">Hapus</button>
            </form>
          </div>
        </div>
        <form x-show="edit" x-cloak method="POST" action="{{ route('areas.update', $a) }}" class="flex gap-2">
          @csrf @method('PUT')
          <input type="hidden" name="_area_form" value="1">
          <input name="name" value="{{ $a->name }}" maxlength="60" class="input" required>
          <button type="submit" class="btn btn-primary">Simpan</button>
          <button type="button" class="btn" @click="edit = false">Batal</button>
        </form>
      </div>
    @empty
      <x-empty icon="building-2" title="Belum ada area" text="Tambahkan area pertama di atas." />
    @endforelse
  </div>
</x-modal>
@endcan

  @if($canOdp)
  {{-- Modal tambah/ubah ODP --}}
  <x-modal show="open" heading="mode==='edit' ? 'Ubah ODP' : 'Tambah ODP'">
    <form method="POST" x-bind:action="action" class="space-y-3">
      @csrf
      <input type="hidden" name="_method" x-bind:value="mode==='edit' ? 'PUT' : 'POST'">
      <input type="hidden" name="_mode" x-bind:value="mode">
      <input type="hidden" name="_id" x-bind:value="id">
      <div class="grid grid-cols-2 gap-3">
        <div><label class="lbl">PON</label>
          <input name="pon" x-model="f.pon" @input="sync()" list="pons" class="input" required>
          <datalist id="pons">@foreach(\App\Models\Odp::distinct()->pluck('pon') as $p)<option value="{{ $p }}">@endforeach</datalist></div>
        <div><label class="lbl">Lantai</label><input type="number" min="0" name="lantai" x-model="f.lantai" @input="sync()" class="input" required></div>
        <div><label class="lbl">Area</label>
          <select name="area" x-model="f.area" @change="sync()" class="input" required>
            <option value="">— pilih area —</option>
            @foreach($areas as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
          </select></div>
        <div><label class="lbl">Nomor ODP</label><input type="number" min="1" name="nomor_odp" x-model="f.nomor_odp" @input="syncName()" class="input" required></div>
        <div class="col-span-2">
  <div class="mb-1 flex items-center justify-between">
    <label class="lbl !mb-0" for="odp-nama">Nama</label>
    <button type="button" class="text-xs text-[#52525b] underline" x-show="nameManual" x-cloak @click="resetName()">Kembalikan otomatis</button>
  </div>
  <input id="odp-nama" name="nama" x-model="f.nama" maxlength="150" class="input"
         placeholder="Otomatis dari PON dan Nomor ODP"
         @input="nameManual = $event.target.value.trim() !== ''; if (!nameManual) syncName()">
          <p class="mt-1 text-xs text-[#71717a]" x-text="nameManual ? 'Nama manual. Tidak berubah otomatis.' : 'Otomatis mengikuti PON dan Nomor ODP. Ketik untuk mengubah manual.'"></p>
        </div>
        <div class="col-span-2"><label class="lbl">Lokasi</label><input name="lokasi" x-model="f.lokasi" class="input" placeholder="PANEL LOADING DOCK 2"></div>
        <div class="col-span-2"><label class="lbl">Status</label>
          <select name="status" x-model="f.status" class="input">@foreach(\App\Models\Odp::STATUSES as $s)<option>{{ $s }}</option>@endforeach</select></div>
        <div><label class="lbl">Splitter 1</label>
          <select name="splitter1_ratio" x-model="f.splitter1_ratio" class="input">@foreach(\App\Models\Odp::RATIOS as $s)<option>{{ $s }}</option>@endforeach</select></div>
        <div><label class="lbl">Splitter 2</label>
          <select name="splitter2_ratio" x-model="f.splitter2_ratio" class="input">@foreach([...\App\Models\Odp::RATIOS,'NONE'] as $s)<option>{{ $s }}</option>@endforeach</select></div>
      </div>
      <p class="text-xs text-amber-700">Perhatian: mengubah/menambah/menghapus ODP merapikan ulang nomor dan urutan dalam grup area + PON + lantai. Nama otomatis ikut menyesuaikan, nama manual tidak diubah.</p>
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
function odpPage(init, groupMax, storeUrl, baseUrl, details) {
  return {
    open: init.open, mode: init.mode, id: init.id, f: init.f,
    areaOpen: init.areaOpen,
    dOpen: false, did: init.detail, details,
    nameManual: false, origKey: null, origNomor: null,
    init() {
      if (this.did && this.details[this.did]) this.dOpen = true;
      this.nameManual = !!this.f.nama && this.f.nama !== this.autoName();
    },
    get d() { return this.details[this.did] || null; },
    get firstFree() {
      if (!this.d) return 1;
      for (let p = 1; p <= this.d.capacity; p++) { if (!this.d.ports[p]) return p; }
      return 1;
    },
    showDetail(id) { this.did = id; this.dOpen = true; },
    get action() { return this.mode === 'create' ? storeUrl : baseUrl + '/' + this.id; },

    autoName(f = this.f) { return (f.pon && f.nomor_odp) ? f.pon + ' ODP ' + f.nomor_odp : ''; },
    syncName() { if (!this.nameManual) this.f.nama = this.autoName(); },
    resetName() { this.nameManual = false; this.f.nama = this.autoName(); },

    key(f) { return (f.area || '') + '|' + f.pon + '|' + f.lantai; },
    sync() {
      const k = this.key(this.f);
      if (this.mode === 'create' || k !== this.origKey) this.f.nomor_odp = (groupMax[k] || 0) + 1;
      else this.f.nomor_odp = this.origNomor;
      this.syncName();
    },

    create() {
      this.mode = 'create'; this.id = null; this.origKey = null; this.nameManual = false;
      this.f = {pon:'', lantai:1, nomor_odp:1, nama:'', area:'', lokasi:'', status:'ACTIVE', splitter1_ratio:'1:8', splitter2_ratio:'1:8'};
      this.open = true;
    },
    edit(o) {
      this.mode = 'edit'; this.id = o.id;
      this.f = {...o, area: o.area || ''};
      this.origKey = this.key(this.f); this.origNomor = o.nomor_odp;
      this.nameManual = o.nama !== this.autoName(o);
      this.open = true;
    }
  };
}
function initSortable() {
  document.querySelectorAll('tbody.sortable').forEach(tb => {
    Sortable.create(tb, {
      handle: '.handle', animation: 150,
      onEnd() {
        const ids = [...tb.querySelectorAll('tr[data-id]')].map(r => +r.dataset.id);
        fetch(tb.dataset.url, {
          method: 'POST',
          headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
          body: JSON.stringify({ids})
        }).then(r => { if (!r.ok) alert('Gagal menyimpan urutan.'); location.reload(); });
      }
    });
  });
}
document.addEventListener('DOMContentLoaded', initSortable);
window.addEventListener('live:updated', () => {
  initSortable();
  const el = document.querySelector('[data-details]');
  if (el) {
    try { window.dispatchEvent(new CustomEvent('odp-details', { detail: JSON.parse(el.textContent || '{}') })); } catch (e) {}
  }
});
</script>
@endpush
@endsection