<x-app-layout :title="$bahan->exists ? 'Edit '.$bahan->nama : 'Tambah Bahan'">
    <div class="mb-6"><a href="{{ $bahan->exists ? route('bahan.show', $bahan) : route('bahan.index') }}" class="link text-sm">← Kembali</a>
        <h1 class="page-title mt-1">{{ $bahan->exists ? 'Edit '.$bahan->nama : 'Tambah Bahan Pakan' }}</h1></div>
    <form method="POST" action="{{ $bahan->exists ? route('bahan.update', $bahan) : route('bahan.store') }}" class="grid gap-6 xl:grid-cols-3">
        @csrf @if ($bahan->exists) @method('PUT') @endif
        <div class="card card-body space-y-4">
            <h2 class="card-title">Identitas</h2>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="label">Kode *</label><input name="kode" class="input" value="{{ old('kode', $bahan->kode) }}" required maxlength="30"></div>
                <div class="col-span-2"><label class="label">Nama *</label><input name="nama" class="input" value="{{ old('nama', $bahan->nama) }}" required></div>
            </div>
            <div><label class="label">Nama latin</label><input name="nama_latin" class="input" value="{{ old('nama_latin', $bahan->nama_latin) }}"></div>
            <div><label class="label">Kategori *</label><select name="kategori_id" class="input" required>@foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $bahan->kategori_id) == $k->id)>{{ $k->nama }}</option>@endforeach</select></div>
            <div><label class="label">Basis nilai nutrisi *</label><select name="basis" class="input">@foreach (\App\Models\BahanPakan::BASIS as $k => $v)<option value="{{ $k }}" @selected(old('basis', $bahan->basis) === $k)>{{ $v }}</option>@endforeach</select><p class="mt-1 text-xs text-stone-500">Isi sesuai basis yang tercantum di sumber. BK selalu % as-fed.</p></div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="label">Harga Rp/kg *</label><input type="number" step="any" min="0" name="harga_per_kg" class="input" value="{{ old('harga_per_kg', $bahan->harga_per_kg ?? 0) }}" required></div>
                <div><label class="label">Min % *</label><input type="number" step="any" min="0" max="100" name="batas_min_default" class="input" value="{{ old('batas_min_default', $bahan->batas_min_default ?? 0) }}" required></div>
                <div><label class="label">Maks % *</label><input type="number" step="any" min="0" max="100" name="batas_maks_default" class="input" value="{{ old('batas_maks_default', $bahan->batas_maks_default ?? 100) }}" required></div>
            </div>
            <div><label class="label">Referensi utama</label><select name="referensi_id" class="input"><option value="">— pilih —</option>@foreach ($referensi as $r)<option value="{{ $r->id }}" @selected(old('referensi_id', $bahan->referensi_id) == $r->id)>{{ $r->kode }} — {{ \Illuminate\Support\Str::limit($r->judul, 50) }}</option>@endforeach</select></div>
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2"><label class="label">Sumber (teks)</label><input name="sumber" class="input" value="{{ old('sumber', $bahan->sumber) }}" placeholder="mis. Analisis proksimat Lab. NMT UB"></div>
                <div><label class="label">Tahun</label><input type="number" name="tahun" class="input" value="{{ old('tahun', $bahan->tahun) }}"></div>
            </div>
            <div><label class="label">Deskripsi</label><textarea name="deskripsi" rows="3" class="input">{{ old('deskripsi', $bahan->deskripsi) }}</textarea></div>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" class="rounded text-emerald-700" @checked(old('aktif', $bahan->aktif ?? true))> Aktif (tampil di workspace)</label>
        </div>
        <div class="card xl:col-span-2">
            <div class="card-body pb-2"><h2 class="card-title">Kandungan nutrisi</h2><p class="muted">Kosongkan bila data tidak tersedia — <b>jangan diisi 0</b> kecuali bahan memang tidak mengandung nutrisi tersebut. Referensi per nutrisi bila berbeda dari referensi utama.</p></div>
            <div class="overflow-x-auto">
                <table class="table-std">
                    <thead><tr><th>Nutrisi</th><th class="num">Nilai</th><th>Referensi</th><th>Sumber lain</th>@can('verifikasi data')<th>Verifikasi</th>@endcan</tr></thead>
                    <tbody>
                    @foreach ($nutrisi as $n)
                        @php($k = $komposisi->get($n->id))
                        <tr>
                            <td><b>{{ $n->kode }}</b> <span class="text-xs text-stone-500">{{ $n->nama }} ({{ $n->satuan }})</span>@if ($n->kode === 'BK') <span class="text-rose-600">*</span>@endif</td>
                            <td><input type="number" step="any" min="0" name="nutrisi[{{ $n->id }}][nilai]" class="input-sm w-28 text-right" value="{{ old("nutrisi.{$n->id}.nilai", $k?->nilai) }}"></td>
                            <td><select name="nutrisi[{{ $n->id }}][referensi_id]" class="input-sm w-40"><option value="">(ikut utama)</option>@foreach ($referensi as $r)<option value="{{ $r->id }}" @selected(old("nutrisi.{$n->id}.referensi_id", $k?->referensi_id) == $r->id)>{{ $r->kode }}</option>@endforeach</select></td>
                            <td><input name="nutrisi[{{ $n->id }}][sumber_ref]" class="input-sm w-40" value="{{ old("nutrisi.{$n->id}.sumber_ref", $k?->sumber_ref) }}"></td>
                            @can('verifikasi data')<td class="text-center"><input type="hidden" name="nutrisi[{{ $n->id }}][terverifikasi]" value="0"><input type="checkbox" name="nutrisi[{{ $n->id }}][terverifikasi]" value="1" class="rounded text-emerald-700" @checked(old("nutrisi.{$n->id}.terverifikasi", $k?->terverifikasi))></td>@endcan
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body flex justify-end gap-2"><a href="{{ url()->previous() }}" class="btn-secondary">Batal</a><button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan</button></div>
        </div>
    </form>
</x-app-layout>
