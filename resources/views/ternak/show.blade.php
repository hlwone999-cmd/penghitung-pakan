@php($A = \App\Support\Angka::class)
<x-app-layout :title="$ternak->nama">
    <a href="{{ route('ternak.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-ink-900"><x-icon name="back" class="h-4 w-4"/> Daftar ternak</a>
    <div class="mb-6 mt-2 flex items-start justify-between gap-3">
        <div class="min-w-0"><h1 class="page-title">{{ $ternak->nama }}</h1>
            <p class="muted mt-2"><span class="font-mono">{{ $ternak->kode }}</span> · {{ $ternak->jenisLabel() }} · {{ $ternak->fase->count() }} fase · basis <b>{{ $ternak->basis_kebutuhan === 'DM' ? 'bahan kering (DM)' : 'as-fed (AF)' }}</b></p></div>
        @can('kelola data master')
            <div class="flex shrink-0 gap-2">
                <a href="{{ route('ternak.edit', $ternak) }}" class="btn-secondary max-sm:px-3" aria-label="Edit"><x-icon name="edit" class="w-4 h-4"/> <span class="hidden sm:inline">Edit</span></a>
                <form method="POST" action="{{ route('ternak.destroy', $ternak) }}" onsubmit="return confirm('Hapus ternak beserta fase & kebutuhannya?')">@csrf @method('DELETE')<button class="btn-danger"><x-icon name="trash" class="w-4 h-4"/></button></form>
            </div>
        @endcan
    </div>
    <div class="space-y-3 sm:space-y-4">
        @forelse ($ternak->fase as $f)
            <div class="card overflow-hidden" x-data="{ edit: false, buka: {{ $loop->first || $ternak->fase->count() <= 2 ? 'true' : 'false' }} }">
                <button type="button" @click="buka=!buka" class="flex w-full items-center gap-3 p-4 text-left sm:px-5" :aria-expanded="buka">
                    <div class="min-w-0 flex-1">
                        <h2 class="card-title">{{ $f->nama_fase }}</h2>
                        <p class="mt-0.5 truncate text-sm text-ink-600">{{ $f->kebutuhan->count() }} kebutuhan @if ($f->keterangan)· {{ $f->keterangan }}@endif @if ($f->konsumsi_bk_kg)· konsumsi BK {{ $A::f($f->konsumsi_bk_kg, 2) }} kg/ekor/hari @endif</p>
                    </div>
                    <x-icon name="chevron-down" class="h-5 w-5 shrink-0 text-ink-400 transition" x-bind:class="buka && 'rotate-180'"/>
                </button>
                <div x-show="buka" x-cloak>
                <div class="flex flex-wrap gap-2 px-4 pb-3 sm:px-5">
                        @can('jalankan simulasi')<a href="{{ route('formulasi.workspace') }}" class="btn-secondary btn-sm">Formulasi</a>@endcan
                        @can('kelola data master')
                            <a href="{{ route('kebutuhan.edit', $f) }}" class="btn-primary btn-sm"><x-icon name="edit" class="w-4 h-4"/> Kebutuhan</a>
                            <button class="btn-secondary btn-sm" @click="edit=!edit">Ubah fase</button>
                            <form method="POST" action="{{ route('fase.destroy', $f) }}" onsubmit="return confirm('Hapus fase?')">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
                        @endcan
                </div>
                @can('kelola data master')
                    <form x-show="edit" x-cloak method="POST" action="{{ route('fase.update', $f) }}" class="mx-4 mb-4 sm:mx-5 grid gap-2 rounded-lg bg-paper p-3 sm:grid-cols-5">@csrf @method('PUT')
                        <input name="nama_fase" class="input sm:col-span-2" value="{{ $f->nama_fase }}" required>
                        <input name="keterangan" class="input" value="{{ $f->keterangan }}" placeholder="Keterangan">
                        <input type="number" step="any" name="konsumsi_bk_kg" class="input" value="{{ $f->konsumsi_bk_kg }}" placeholder="Konsumsi BK kg">
                        <input type="hidden" name="urutan" value="{{ $f->urutan }}"><button class="btn-primary">Simpan</button>
                    </form>
                @endcan
                <div class="overflow-x-auto">
                    <table class="table-std">
                        <thead><tr><th>Nutrisi</th><th class="num">Min</th><th class="num">Maks</th><th class="hidden sm:table-cell">Sumber</th><th class="hidden sm:table-cell">Status</th></tr></thead>
                        <tbody>
                        @forelse ($f->kebutuhan->sortBy(fn ($k) => $k->nutrisi?->urutan) as $k)
                            <tr><td><div class="flex items-center gap-1.5"><b class="font-mono">{{ $k->nutrisi?->kode }}</b>
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full sm:hidden {{ $k->terverifikasi ? 'bg-leaf-600' : 'bg-sun-500' }}" title="{{ $k->terverifikasi ? 'Terverifikasi' : 'Belum diverifikasi' }}"></span></div>
                                    <div class="text-xs text-ink-600">{{ $k->nutrisi?->nama }} ({{ $k->nutrisi?->satuan }})<span class="sm:hidden"> · {{ $k->referensi?->kode ?? $k->sumber }}</span></div></td>
                                <td class="num">{{ $A::f($k->min_nilai, 2) }}</td><td class="num">{{ $A::f($k->max_nilai, 2) }}</td>
                                <td class="hidden text-xs sm:table-cell">{{ $k->referensi?->kode ?? $k->sumber }}</td><td class="hidden sm:table-cell"><x-verif-badge :ok="$k->terverifikasi"/></td></tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-ink-600">Belum ada kebutuhan nutrisi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-ink-600">Belum ada fase produksi.</div>
        @endforelse

        @can('kelola data master')
            <form method="POST" action="{{ route('fase.store', $ternak) }}" class="card card-body">@csrf
                <h2 class="card-title mb-3">Tambah fase produksi</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <input name="nama_fase" class="input col-span-2" placeholder="Nama fase, mis. Laktasi awal" required>
                    <input name="keterangan" class="input col-span-2 sm:col-span-1" placeholder="Keterangan">
                    <input type="number" step="any" name="konsumsi_bk_kg" class="input" placeholder="Konsumsi BK (kg/hari)">
                    <input type="number" name="urutan" class="input" placeholder="Urutan" value="{{ $ternak->fase->count() + 1 }}">
                </div>
                <div class="mt-3"><button class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah fase</button></div>
            </form>
        @endcan
    </div>
</x-app-layout>
