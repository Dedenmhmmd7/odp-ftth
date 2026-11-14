@extends('layouts.app')
@section('title', 'User')
@section('subtitle', 'Kelola akun dan role pengguna.')
@section('content')
@php
  $mode = old('_mode');
  $init = [
    'open' => (bool) $mode, 'mode' => $mode ?: 'create', 'id' => old('_id'),
    'f' => ['username'=>old('username',''),'name'=>old('name',''),'role'=>old('role','user'),'password'=>''],
  ];
@endphp
<div x-data="userPage(@js($init), '{{ route('users.store') }}', '{{ url('users') }}')">
  <div class="mb-4 flex justify-end"><button type="button" class="btn btn-primary" @click="create()">+ Tambah user</button></div>

  <x-panel>
    <table class="w-full">
      <thead><tr><th class="th">Username</th><th class="th">Nama</th><th class="th">Role</th><th class="th text-right">Aksi</th></tr></thead>
      <tbody>
      @foreach($users as $u)
        <tr class="border-t border-[#efeff1]">
          <td class="td font-medium">{{ $u->username }}</td>
          <td class="td">{{ $u->name }}</td>
          <td class="td">{{ $u->roleLabel() }}</td>
          <td class="td">
            <div class="flex justify-end gap-1">
              <button type="button" class="btn" @click="edit(@js($u->only(['id','username','name','role'])))">Ubah</button>
              @if($u->id !== auth()->id())
                <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus user {{ $u->username }}?" data-title="Hapus data?">
                  @csrf @method('DELETE')<button class="btn btn-danger">Hapus</button></form>
              @endif
            </div>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </x-panel>

  <x-modal show="open" max="max-w-md" heading="mode==='edit' ? 'Ubah user' : 'Tambah user'">
    <form method="POST" x-bind:action="action" class="space-y-3">
      @csrf
      <input type="hidden" name="_method" x-bind:value="mode==='edit' ? 'PUT' : 'POST'">
      <input type="hidden" name="_mode" x-bind:value="mode">
      <input type="hidden" name="_id" x-bind:value="id">
      <div><label class="lbl">Username (a-z, 0-9, _ . -, 3–20)</label><input name="username" x-model="f.username" class="input" required></div>
      <div><label class="lbl">Nama</label><input name="name" x-model="f.name" class="input" required></div>
      <div><label class="lbl">Role</label>
        <select name="role" x-model="f.role" class="input">@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select></div>
      <div><label class="lbl" x-text="mode==='edit' ? 'Password baru (kosongkan jika tidak diubah)' : 'Password (min. 10 karakter)'"></label>
        <input type="password" name="password" x-model="f.password" class="input" minlength="10" x-bind:required="mode==='create'" autocomplete="new-password"></div>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn" @click="open=false">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </x-modal>
</div>

@push('scripts')
<script>
function userPage(init, storeUrl, baseUrl) {
  return {
    open: init.open, mode: init.mode, id: init.id, f: init.f,
    get action() { return this.mode === 'create' ? storeUrl : baseUrl + '/' + this.id; },
    create() { this.mode = 'create'; this.id = null; this.f = {username:'', name:'', role:'user', password:''}; this.open = true; },
    edit(u) { this.mode = 'edit'; this.id = u.id; this.f = {username:u.username, name:u.name, role:u.role, password:''}; this.open = true; }
  };
}
</script>
@endpush
@endsection