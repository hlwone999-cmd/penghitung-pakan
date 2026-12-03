<x-app-layout :title="$ternak->exists ? 'Edit Ternak' : 'Tambah Ternak'">
    <div class="mb-6"><a href="{{ route('ternak.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-ink-900"><x-icon name="back" class="h-4 w-4"/> Kembali</a><h1 class="page-title mt-1">{{ $ternak->exists ? 'Edit '.$ternak->nama : 'Tambah Jenis Ternak' }}</h1></div>
    <form method="POST" action="{{ $ternak->exists ? route('ternak.update', $ternak) : route('ternak.store') }}" class="card card-body max-w-2xl space-y-4">
        @csrf @if ($ternak->exists) @method('PUT') @endif
        <div class="grid gap-3 sm:grid-cols-3">
            <div><label class="label">Kode *</label><input name="kode" class="input" value="{{ old('kode', $ternak->kode) }}" required></div>
            <div class="sm:col-span-2"><label class="label">Nama *</label><input name="nama" class="input" value="{{ old('nama', $ternak->nama) }}" required></div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">Jenis *</label><select name="jenis_ternak" class="input">@foreach (\App\Models\Ternak::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis_ternak', $ternak->jenis_ternak) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Basis kebutuhan *</label><select name="basis_kebutuhan" class="input"><option value="DM" @selected(old('basis_kebutuhan', $ternak->basis_kebutuhan) === 'DM')>Bahan kering (DM) — lazim ruminansia</option><option value="AF" @selected(old('basis_kebutuhan', $ternak->basis_kebutuhan) === 'AF')>As-fed (AF) — lazim unggas</option></select></div>
        </div>
        <div><label class="label">Deskripsi</label><textarea name="deskripsi" class="input" rows="3">{{ old('deskripsi', $ternak->deskripsi) }}</textarea></div>
        <div class="flex justify-end"><button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan</button></div>
    </form>
</x-app-layout>
