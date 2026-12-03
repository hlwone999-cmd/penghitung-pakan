<x-app-layout title="Referensi">
    <div class="mb-6"><a href="{{ route('referensi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-ink-900"><x-icon name="back" class="h-4 w-4"/> Kembali</a><h1 class="page-title mt-1">{{ $referensi->exists ? 'Edit Referensi' : 'Tambah Referensi' }}</h1></div>
    <form method="POST" action="{{ $referensi->exists ? route('referensi.update', $referensi) : route('referensi.store') }}" class="card card-body max-w-3xl space-y-4">
        @csrf @if ($referensi->exists) @method('PUT') @endif
        <div class="grid gap-3 sm:grid-cols-4">
            <div><label class="label">Kode *</label><input name="kode" class="input" value="{{ old('kode', $referensi->kode) }}" required></div>
            <div><label class="label">Jenis *</label><select name="jenis" class="input">@foreach (\App\Models\Referensi::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis', $referensi->jenis) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Tahun</label><input type="number" name="tahun" class="input" value="{{ old('tahun', $referensi->tahun) }}"></div>
        </div>
        <div><label class="label">Judul *</label><input name="judul" class="input" value="{{ old('judul', $referensi->judul) }}" required></div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">Penulis</label><input name="penulis" class="input" value="{{ old('penulis', $referensi->penulis) }}"></div>
            <div><label class="label">Penerbit / Jurnal</label><input name="penerbit" class="input" value="{{ old('penerbit', $referensi->penerbit) }}"></div>
            <div><label class="label">DOI</label><input name="doi" class="input" value="{{ old('doi', $referensi->doi) }}" placeholder="10.xxxx/xxxxx"></div>
            <div><label class="label">URL</label><input type="url" name="url" class="input" value="{{ old('url', $referensi->url) }}"></div>
        </div>
        <div><label class="label">Catatan</label><textarea name="catatan" rows="2" class="input">{{ old('catatan', $referensi->catatan) }}</textarea></div>
        @can('verifikasi data')<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="terverifikasi" value="1" class="rounded text-leaf-700" @checked(old('terverifikasi', $referensi->terverifikasi))> Referensi terverifikasi</label>@endcan
        <div class="flex justify-between">
            <button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan</button>
        </div>
    </form>
    @if ($referensi->exists)
        <form method="POST" action="{{ route('referensi.destroy', $referensi) }}" class="mt-4 max-w-3xl text-right" onsubmit="return confirm('Hapus referensi?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus referensi</button></form>
    @endif
</x-app-layout>
