<x-app-layout :title="$bahan->exists ? 'Edit '.$bahan->nama : 'Tambah Bahan'">
    <div class="mb-5"><a href="{{ $bahan->exists ? route('bahan.show', $bahan) : route('bahan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-ink-900"><x-icon name="back" class="h-4 w-4"/> Kembali</a>
        <h1 class="page-title mt-2">{!! $bahan->exists ? 'Edit <span class="page-title-accent">'.e($bahan->nama).'</span>' : 'Tambah <span class="page-title-accent">bahan pakan</span>' !!}</h1></div>
    <form method="POST" action="{{ $bahan->exists ? route('bahan.update', $bahan) : route('bahan.store') }}" class="grid gap-6 xl:grid-cols-3">
        @csrf @if ($bahan->exists) @method('PUT') @endif
        <div class="card card-body h-fit space-y-4 xl:sticky xl:top-24">
            <h2 class="card-title">Identitas</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                <div><label class="label">Kode *</label><input name="kode" class="input" value="{{ old('kode', $bahan->kode) }}" required maxlength="30"></div>
                <div class="sm:col-span-2"><label class="label">Nama *</label><input name="nama" class="input" value="{{ old('nama', $bahan->nama) }}" required></div>
            </div>
            <div><label class="label">Nama latin</label><input name="nama_latin" class="input" value="{{ old('nama_latin', $bahan->nama_latin) }}"></div>
            <div><label class="label">Kategori *</label><select name="kategori_id" class="input" required>@foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $bahan->kategori_id) == $k->id)>{{ $k->nama }}</option>@endforeach</select></div>
            <div><label class="label">Basis nilai nutrisi *</label><select name="basis" class="input">@foreach (\App\Models\BahanPakan::BASIS as $k => $v)<option value="{{ $k }}" @selected(old('basis', $bahan->basis) === $k)>{{ $v }}</option>@endforeach</select><p class="mt-1 text-xs text-ink-600">Isi sesuai basis yang tercantum di sumber. BK selalu % as-fed.</p></div>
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
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" class="h-5 w-5" @checked(old('aktif', $bahan->aktif ?? true))> Aktif (tampil di workspace)</label>
        </div>
        <div class="card xl:col-span-2">
            <div class="card-body pb-2"><h2 class="card-title">Kandungan nutrisi</h2><p class="muted">Kosongkan bila data tidak tersedia — <b>jangan diisi 0</b> kecuali bahan memang tidak mengandung nutrisi tersebut. Referensi per nutrisi bila berbeda dari referensi utama.</p></div>
            <div class="hidden grid-cols-[minmax(0,1fr)_9rem_9rem_10rem_4.5rem] gap-3 bg-ink-900 px-5 py-2.5 text-xs font-semibold text-white sm:grid">
                <span>Nutrisi</span><span class="text-right">Nilai</span><span>Referensi</span><span>Sumber lain</span>@can('verifikasi data')<span class="text-center">Verif.</span>@endcan
            </div>
            <div class="divide-y divide-ink-900/[0.07] border-t border-ink-900/10 sm:border-t-0">
                @foreach ($nutrisi as $n)
                    @php($k = $komposisi->get($n->id))
                    <div class="grid grid-cols-[minmax(0,1fr)_9rem] items-center gap-x-3 gap-y-2 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_9rem_9rem_10rem_4.5rem] sm:px-5 sm:py-2">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-1.5"><b class="font-mono">{{ $n->kode }}</b>@if ($n->kode === 'BK')<span class="text-rose-600">*</span>@endif<span class="truncate text-xs text-ink-600">{{ $n->nama }}</span></div>
                        </div>
                        <label class="relative block">
                            <span class="sr-only">Nilai {{ $n->nama }}</span>
                            <input type="number" inputmode="decimal" step="any" min="0" name="nutrisi[{{ $n->id }}][nilai]" class="input py-2 text-right font-mono {{ mb_strlen($n->satuan) > 3 ? 'pr-[4.5rem]' : 'pr-10' }}" value="{{ old("nutrisi.{$n->id}.nilai", $k?->nilai) }}" placeholder="—">
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-ink-400">{{ $n->satuan }}</span>
                        </label>
                        <div class="col-span-2 grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-center gap-2 sm:col-span-3 sm:grid-cols-[9rem_10rem_4.5rem] sm:gap-3">
                            <select name="nutrisi[{{ $n->id }}][referensi_id]" class="input-sm h-9 w-full font-sans" aria-label="Referensi {{ $n->kode }}"><option value="">Ref. utama</option>@foreach ($referensi as $r)<option value="{{ $r->id }}" @selected(old("nutrisi.{$n->id}.referensi_id", $k?->referensi_id) == $r->id)>{{ $r->kode }}</option>@endforeach</select>
                            <input name="nutrisi[{{ $n->id }}][sumber_ref]" class="input-sm h-9 w-full font-sans" placeholder="Sumber lain" aria-label="Sumber lain {{ $n->kode }}" value="{{ old("nutrisi.{$n->id}.sumber_ref", $k?->sumber_ref) }}">
                            @can('verifikasi data')
                                <label class="flex items-center justify-center gap-1.5 text-xs text-ink-600" title="Terverifikasi"><input type="hidden" name="nutrisi[{{ $n->id }}][terverifikasi]" value="0"><input type="checkbox" name="nutrisi[{{ $n->id }}][terverifikasi]" value="1" class="h-5 w-5" @checked(old("nutrisi.{$n->id}.terverifikasi", $k?->terverifikasi))><span class="sm:hidden">Verif.</span></label>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-10 grid grid-cols-2 gap-2 rounded-b-2xl border-t border-ink-900/10 bg-white/95 p-3 backdrop-blur sm:flex sm:justify-end sm:p-5 lg:static lg:bg-white"><a href="{{ url()->previous() }}" class="btn-secondary">Batal</a><button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan</button></div>
        </div>
    </form>
</x-app-layout>
