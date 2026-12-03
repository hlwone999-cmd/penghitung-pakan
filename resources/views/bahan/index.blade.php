@php($A = \App\Support\Angka::class)
<x-app-layout title="Bahan Pakan">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="page-title">Database Bahan Pakan</h1><p class="muted">{{ $bahan->total() }} bahan · nilai nutrisi sesuai basis sumber (AF/DM) · nilai kosong (—) = data tidak tersedia, bukan nol.</p></div>
        @can('kelola data master')<a href="{{ route('bahan.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah Bahan</a>@endcan
    </div>
    <form class="card card-body mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" class="input sm:w-64" placeholder="Cari nama / kode / nama latin…">
        <select name="kategori" class="input sm:w-52"><option value="">Semua kategori</option>@foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>@endforeach</select>
        <select name="basis" class="input sm:w-40"><option value="">Semua basis</option><option value="AF" @selected(request('basis') === 'AF')>As-Fed</option><option value="DM" @selected(request('basis') === 'DM')>Dry Matter</option></select>
        <select name="verifikasi" class="input sm:w-52"><option value="">Semua status data</option><option value="sudah" @selected(request('verifikasi') === 'sudah')>Seluruhnya terverifikasi</option><option value="belum" @selected(request('verifikasi') === 'belum')>Ada yang belum terverifikasi</option></select>
        <button class="btn-secondary">Filter</button>
        @if (request()->hasAny(['q', 'kategori', 'basis', 'verifikasi']))<a href="{{ route('bahan.index') }}" class="btn-secondary">Reset</a>@endif
    </form>
    <div class="card overflow-x-auto">
        <table class="table-std">
            <thead><tr><th>Kode</th><th>Bahan</th><th>Kategori</th><th>Basis</th>
                @foreach ($nutrisi->take(9) as $n)<th class="num" title="{{ $n->nama }}">{{ $n->kode }}<div class="normal-case font-normal">{{ $n->satuan }}</div></th>@endforeach
                <th class="num">Harga</th><th>Sumber</th><th>Data</th></tr></thead>
            <tbody>
            @forelse ($bahan as $b)
                <tr>
                    <td class="text-xs font-mono">{{ $b->kode }}</td>
                    <td><a href="{{ route('bahan.show', $b) }}" class="link">{{ $b->nama }}</a>@if ($b->nama_latin)<div class="text-xs italic text-stone-500">{{ $b->nama_latin }}</div>@endif @unless ($b->aktif)<span class="badge-gray">nonaktif</span>@endunless</td>
                    <td class="text-xs">{{ $b->kategori?->nama }}</td>
                    <td><span class="badge-gray">{{ $b->basis }}</span></td>
                    @foreach ($nutrisi->take(9) as $n)
                        @php($v = $b->nilai($n->kode))
                        <td class="num text-xs {{ $v === null ? 'text-stone-300' : '' }}">{{ $v === null ? '—' : $A::f($v, $n->satuan === '%' ? 2 : 0) }}</td>
                    @endforeach
                    <td class="num text-xs">{{ $A::f($b->harga_per_kg, 0) }}</td>
                    <td class="text-xs">{{ $b->referensi?->kode ?? $b->sumber }}{{ $b->tahun ? ' ('.$b->tahun.')' : '' }}</td>
                    <td><x-verif-badge :ok="! $b->punyaDataBelumTerverifikasi()"/></td>
                </tr>
            @empty
                <tr><td colspan="20" class="py-10 text-center text-stone-500">Tidak ada bahan yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $bahan->links() }}</div>
</x-app-layout>
