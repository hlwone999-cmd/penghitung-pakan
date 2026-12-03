@php($A = \App\Support\Angka::class)
<x-app-layout :title="$ternak->nama">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div><a href="{{ route('ternak.index') }}" class="link text-sm">← Daftar ternak</a>
            <h1 class="page-title mt-1">{{ $ternak->nama }}</h1>
            <p class="muted">{{ $ternak->kode }} · {{ $ternak->jenisLabel() }} · kebutuhan dalam basis <b>{{ $ternak->basis_kebutuhan === 'DM' ? 'bahan kering (DM)' : 'as-fed (AF)' }}</b></p></div>
        @can('kelola data master')
            <div class="flex gap-2">
                <a href="{{ route('ternak.edit', $ternak) }}" class="btn-secondary"><x-icon name="edit" class="w-4 h-4"/> Edit</a>
                <form method="POST" action="{{ route('ternak.destroy', $ternak) }}" onsubmit="return confirm('Hapus ternak beserta fase & kebutuhannya?')">@csrf @method('DELETE')<button class="btn-danger"><x-icon name="trash" class="w-4 h-4"/></button></form>
            </div>
        @endcan
    </div>
    <div class="space-y-6">
        @forelse ($ternak->fase as $f)
            <div class="card" x-data="{ edit: false }">
                <div class="card-body pb-2 flex flex-wrap items-start justify-between gap-2">
                    <div><h2 class="card-title">{{ $f->nama_fase }}</h2><p class="muted">{{ $f->keterangan }} @if ($f->konsumsi_bk_kg)· konsumsi BK {{ $A::f($f->konsumsi_bk_kg, 2) }} kg/ekor/hari @endif</p></div>
                    <div class="flex gap-2">
                        @can('jalankan simulasi')<a href="{{ route('formulasi.workspace') }}" class="btn-secondary btn-sm">Formulasi</a>@endcan
                        @can('kelola data master')
                            <a href="{{ route('kebutuhan.edit', $f) }}" class="btn-primary btn-sm"><x-icon name="edit" class="w-4 h-4"/> Kebutuhan</a>
                            <button class="btn-secondary btn-sm" @click="edit=!edit">Ubah fase</button>
                            <form method="POST" action="{{ route('fase.destroy', $f) }}" onsubmit="return confirm('Hapus fase?')">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
                        @endcan
                    </div>
                </div>
                @can('kelola data master')
                    <form x-show="edit" x-cloak method="POST" action="{{ route('fase.update', $f) }}" class="mx-5 mb-4 grid gap-2 rounded-lg bg-stone-50 p-3 sm:grid-cols-5">@csrf @method('PUT')
                        <input name="nama_fase" class="input sm:col-span-2" value="{{ $f->nama_fase }}" required>
                        <input name="keterangan" class="input" value="{{ $f->keterangan }}" placeholder="Keterangan">
                        <input type="number" step="any" name="konsumsi_bk_kg" class="input" value="{{ $f->konsumsi_bk_kg }}" placeholder="Konsumsi BK kg">
                        <input type="hidden" name="urutan" value="{{ $f->urutan }}"><button class="btn-primary">Simpan</button>
                    </form>
                @endcan
                <div class="overflow-x-auto">
                    <table class="table-std">
                        <thead><tr><th>Nutrisi</th><th class="num">Minimum</th><th class="num">Maksimum</th><th>Sumber</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($f->kebutuhan->sortBy(fn ($k) => $k->nutrisi?->urutan) as $k)
                            <tr><td><b>{{ $k->nutrisi?->kode }}</b> <span class="text-xs text-stone-500">{{ $k->nutrisi?->nama }} ({{ $k->nutrisi?->satuan }})</span></td>
                                <td class="num">{{ $A::f($k->min_nilai, 2) }}</td><td class="num">{{ $A::f($k->max_nilai, 2) }}</td>
                                <td class="text-xs">{{ $k->referensi?->kode ?? $k->sumber }}</td><td><x-verif-badge :ok="$k->terverifikasi"/></td></tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-stone-500">Belum ada kebutuhan nutrisi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-stone-500">Belum ada fase produksi.</div>
        @endforelse

        @can('kelola data master')
            <form method="POST" action="{{ route('fase.store', $ternak) }}" class="card card-body">@csrf
                <h2 class="card-title mb-3">Tambah fase produksi</h2>
                <div class="grid gap-3 sm:grid-cols-5">
                    <input name="nama_fase" class="input sm:col-span-2" placeholder="Nama fase, mis. Laktasi awal" required>
                    <input name="keterangan" class="input" placeholder="Keterangan">
                    <input type="number" step="any" name="konsumsi_bk_kg" class="input" placeholder="Konsumsi BK (kg/hari)">
                    <input type="number" name="urutan" class="input" placeholder="Urutan" value="{{ $ternak->fase->count() + 1 }}">
                </div>
                <div class="mt-3"><button class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah fase</button></div>
            </form>
        @endcan
    </div>
</x-app-layout>
