<x-app-layout title="Atribut Nutrisi">
    <div class="mb-6"><h1 class="page-title">Atribut <span class="page-title-accent">nutrisi</span></h1><p class="muted mt-2">{{ $nutrisi->count() }} atribut. BK adalah dasar konversi As-Fed ↔ Dry Matter dan tidak dapat dihapus.</p></div>
    <div class="card overflow-x-auto">
        <table class="table-std table-cards">
            <thead><tr><th>Kode</th><th>Nama</th><th>Satuan</th><th class="num">Urutan</th><th>Deskripsi</th>@can('kelola data master')<th></th>@endcan</tr></thead>
            <tbody>
            @foreach ($nutrisi as $n)
                <tr x-data="{ e: false }">
                    <template x-if="!e"><td class="cell-main font-mono font-semibold">{{ $n->kode }}</td></template>
                    <template x-if="!e"><td data-label="Nama">{{ $n->nama }}</td></template>
                    <template x-if="!e"><td data-label="Satuan">{{ $n->satuan }}</td></template>
                    <template x-if="!e"><td class="num" data-label="Urutan">{{ $n->urutan }}</td></template>
                    <template x-if="!e"><td class="cell-block text-xs text-ink-600">{{ $n->deskripsi }}</td></template>
                    @can('kelola data master')
                        <template x-if="!e"><td class="whitespace-nowrap"><button class="link text-sm" @click="e=true">Edit</button>
                            @if ($n->kode !== 'BK')<form method="POST" action="{{ route('nutrisi.destroy', $n) }}" class="inline" onsubmit="return confirm('Hapus atribut nutrisi? Semua nilai bahan & kebutuhan untuk atribut ini ikut terhapus.')">@csrf @method('DELETE')<button class="ml-2 text-sm text-rose-600 hover:underline">Hapus</button></form>@endif</td></template>
                        <template x-if="e"><td colspan="6">
                            <form method="POST" action="{{ route('nutrisi.update', $n) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')
                                <input name="kode" class="input-sm w-24" value="{{ $n->kode }}" @readonly($n->kode === 'BK')><input name="nama" class="input-sm w-56" value="{{ $n->nama }}"><input name="satuan" class="input-sm w-24" value="{{ $n->satuan }}"><input type="number" name="urutan" class="input-sm w-20" value="{{ $n->urutan }}"><input name="deskripsi" class="input-sm flex-1" value="{{ $n->deskripsi }}">
                                <button class="btn-primary btn-sm">Simpan</button><button type="button" class="btn-secondary btn-sm" @click="e=false">Batal</button>
                            </form></td></template>
                    @endcan
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @can('kelola data master')
        <form method="POST" action="{{ route('nutrisi.store') }}" class="card card-body mt-6">@csrf
            <h2 class="card-title mb-3">Tambah atribut nutrisi</h2>
            <div class="grid gap-2 sm:grid-cols-6">
                <input name="kode" class="input" placeholder="Kode, mis. NA" required><input name="nama" class="input sm:col-span-2" placeholder="Nama, mis. Natrium" required><input name="satuan" class="input" placeholder="Satuan, mis. %" required><input type="number" name="urutan" class="input" placeholder="Urutan" value="{{ $nutrisi->max('urutan') + 1 }}"><button class="btn-primary">Tambah</button>
            </div>
        </form>
    @endcan
</x-app-layout>
