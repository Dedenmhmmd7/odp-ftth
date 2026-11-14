<form method="GET" class="nv-filter">
  <div class="w-36"><label class="lbl">PON</label>
    <select name="pon" class="input" onchange="this.form.submit()">
      <option value="">Semua</option>
      @foreach($pons as $p)<option value="{{ $p }}" @selected(request('pon')===$p)>{{ $p }}</option>@endforeach
    </select></div>
  <div class="w-32"><label class="lbl">Lantai</label>
    <select name="lantai" class="input" onchange="this.form.submit()">
      <option value="">Semua</option>
      @foreach($lantais as $l)<option value="{{ $l }}" @selected((string)request('lantai')===(string)$l)>{{ $l }}</option>@endforeach
    </select></div>
  <div class="nv-search"><label class="lbl">Cari</label>
    <div class="relative">
      <i data-lucide="search"></i>
      <input name="q" value="{{ request('q') }}" class="input" placeholder="Nama ODP, lokasi, pelanggan…"
             x-data @input.debounce.500ms="$el.form.submit()">
    </div></div>
  @if(request()->hasAny(['pon','lantai','q']))<a href="{{ url()->current() }}" class="btn">Reset</a>@endif
</form>