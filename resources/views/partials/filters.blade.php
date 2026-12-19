<form method="GET" class="nv-filter" data-live>
  <div class="w-44"><label class="lbl">Area</label>
    <select name="area" class="input">
      <option value="">Semua</option>
      @foreach(\App\Models\Area::names() as $a)
        <option value="{{ $a }}" @selected(request('area') === $a)>{{ $a }}</option>
      @endforeach
      <option value="__none" @selected(request('area') === '__none')>Tanpa area</option>
    </select></div>
  <div class="w-36"><label class="lbl">PON</label>
    <select name="pon" class="input">
      <option value="">Semua</option>
      @foreach($pons as $p)<option value="{{ $p }}" @selected(request('pon') === $p)>{{ $p }}</option>@endforeach
    </select></div>
  <div class="w-32"><label class="lbl">Lantai</label>
    <select name="lantai" class="input">
      <option value="">Semua</option>
      @foreach($lantais as $l)<option value="{{ $l }}" @selected((string) request('lantai') === (string) $l)>{{ $l }}</option>@endforeach
    </select></div>
  <div class="nv-search"><label class="lbl">Cari</label>
    <div class="relative">
      <i data-lucide="search"></i>
      <input name="q" value="{{ request('q') }}" class="input" placeholder="Nama ODP, lokasi, pelanggan…" autocomplete="off">
    </div></div>
</form>