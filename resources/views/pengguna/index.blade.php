@extends('layouts.app')
@section('title', 'Data Pengguna')
@section('subtitle', 'Kelola akun Admin, Petugas Retur, dan Pelanggan')

@section('content')
<div class="card">
    <div class="toolbar" style="justify-content:flex-end">
        <button type="button" class="btn" onclick="formPengguna()">+ Tambah Pengguna</button>
    </div>
    <table>
        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @foreach($pengguna as $p)
            <tr>
                <td><strong>{{ $p->nama }}</strong></td>
                <td>{{ $p->username }}</td>
                <td>{{ ucfirst($p->role) }}</td>
                <td class="c" style="white-space:nowrap">
                    <button type="button" class="btn sm" onclick='formPengguna(@json($p))'>Ubah</button>
                    @if($p->id !== auth()->id())
                    <form method="POST" action="{{ route('pengguna.destroy', $p) }}" style="display:inline" onsubmit="return confirm('Hapus pengguna {{ e($p->nama) }}?')">
                        @csrf @method('DELETE')
                        <button class="btn sm d">Hapus</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<dialog id="dlg">
    <form method="POST" id="frm">
        @csrf <span id="spoof"></span>
        <h3 id="judul" style="margin-top:0">Tambah Pengguna</h3>
        <label>Nama</label><input name="nama" id="f_nama" required>
        <label>Username</label><input name="username" id="f_user" required>
        <label>Password <small class="muted" id="hintPw"></small></label><input name="password" id="f_pw" type="password" minlength="6">
        <label>Peran</label>
        <select name="role" id="f_role"><option value="petugas">Petugas Retur</option><option value="admin">Admin</option><option value="pelanggan">Pelanggan</option></select>
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px">
            <button type="button" class="btn out" onclick="dlg.close()">Batal</button>
            <button class="btn">Simpan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
const dlg = document.getElementById('dlg');
function formPengguna(p = null) {
    const f = document.getElementById('frm');
    document.getElementById('judul').textContent = p ? 'Ubah Pengguna' : 'Tambah Pengguna';
    f.action = p ? @json(url('/pengguna')) + '/' + p.id : @json(route('pengguna.store'));
    document.getElementById('spoof').innerHTML = p ? '<input type="hidden" name="_method" value="PUT">' : '';
    f_nama.value = p?.nama ?? ''; f_user.value = p?.username ?? ''; f_role.value = p?.role ?? 'petugas';
    f_pw.value = ''; f_pw.required = !p;
    document.getElementById('hintPw').textContent = p ? '(kosongkan jika tidak diganti)' : '';
    dlg.showModal();
}
</script>
@endpush