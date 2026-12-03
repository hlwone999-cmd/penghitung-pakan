@php($A = \App\Support\Angka::class)
@php($V = \App\Support\Visual::class)
<x-app-layout title="Bahan Pakan">
    <div class="mb-5 flex items-end justify-between gap-3">
        <div class="min-w-0"><h1 class="page-title">Bahan <span class="page-title-accent">pakan</span></h1><p class="muted mt-2"><b class="font-mono text-ink-900">{{ $bahan->total() }}</b> bahan · nilai sesuai basis sumber (AF/DM) · <span class="whitespace-nowrap">— = tidak tersedia</span>, bukan nol.</p></div>
        @can('kelola data master')<a href="{{ route('bahan.create') }}" class="btn-primary shrink-0 max-sm:h-12 max-sm:w-12 max-sm:rounded-2xl max-sm:p-0" aria-label="Tambah bahan"><x-icon name="plus" class="h-5 w-5 sm:h-4 sm:w-4"/> <span class="hidden sm:inline">Tambah Bahan</span></a>@endcan
    </div>
    @php($adaFilter = (bool) (request('kategori') || request('basis') || request('verifikasi')))
    <form x-data="{ f: {{ $adaFilter ? 'true' : 'false' }} }" class="card mb-4 grid gap-2 p-3 sm:flex sm:flex-wrap sm:p-5">
        <div class="flex gap-2 sm:contents">
            <div class="relative min-w-0 flex-1 sm:w-64 sm:flex-none">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"/>
                <input type="search" name="q" value="{{ request('q') }}" class="input py-3 pl-9 text-base sm:py-2 sm:text-sm" placeholder="Cari nama / kode / latin…">
            </div>
            <button type="button" @click="f=!f" class="btn-ghost relative shrink-0 px-3 sm:hidden" :class="f && 'bg-ink-900 text-white hover:bg-ink-800'" aria-label="Tampilkan filter">
                <x-icon name="filter" class="h-5 w-5"/>
                @if ($adaFilter)<span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-sun-400"></span>@endif
            </button>
        </div>
        <div class="grid gap-2 sm:contents" :class="f ? '' : 'max-sm:hidden'">
        <select name="kategori" class="input sm:w-52"><option value="">Semua kategori</option>@foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>@endforeach</select>
        <select name="basis" class="input sm:w-40"><option value="">Semua basis</option><option value="AF" @selected(request('basis') === 'AF')>As-Fed</option><option value="DM" @selected(request('basis') === 'DM')>Dry Matter</option></select>
        <select name="verifikasi" class="input sm:w-52"><option value="">Semua status data</option><option value="sudah" @selected(request('verifikasi') === 'sudah')>Seluruhnya terverifikasi</option><option value="belum" @selected(request('verifikasi') === 'belum')>Ada yang belum terverifikasi</option></select>
        <div class="grid grid-cols-2 gap-2 sm:flex">
            <button class="btn-primary">Terapkan</button>
            @if (request()->hasAny(['q', 'kategori', 'basis', 'verifikasi']))<a href="{{ route('bahan.index') }}" class="btn-ghost">Reset</a>@endif
        </div>
        </div>
    </form>
    {{-- Daftar kartu (HP) --}}
    <div class="grid gap-2 sm:grid-cols-2 md:hidden">
        @forelse ($bahan as $b)
            @php($w = $V::warna($b->kategori?->kode, $b->id))
            <a href="{{ route('bahan.show', $b) }}" class="card flex min-w-0 items-center gap-3 p-3 transition active:scale-[0.99]">
                <span class="tile h-12 w-12 rounded-xl" style="background-color: {{ $w }}; color: {{ $V::terang($w) ? '#12212c' : '#fff' }}">{{ $V::monogram($b->nama) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <span class="truncate font-semibold">{{ $b->nama }}</span>
                        @if ($b->punyaDataBelumTerverifikasi())<span class="h-2 w-2 shrink-0 rounded-full bg-sun-500" title="Ada data belum diverifikasi"></span>@else<span class="shrink-0 text-xs font-bold text-leaf-700" title="Terverifikasi">✓</span>@endif
                    </div>
                    <div class="truncate text-xs text-ink-600"><span class="font-mono">{{ $b->kode }}</span> · {{ \Illuminate\Support\Str::after($b->kategori?->nama, 'Sumber ') }} · {{ $b->basis }}</div>
                    <div class="mt-1 flex gap-3 font-mono text-xs"><span><span class="text-ink-400">BK</span> {{ $A::f($b->nilai('BK'), 1) }}</span><span><span class="text-ink-400">PK</span> {{ $A::f($b->nilai('PK'), 1) }}</span></div>
                </div>
                <div class="shrink-0 text-right">
                    <div class="font-mono text-sm font-extrabold">{{ $A::f($b->harga_per_kg, 0) }}</div>
                    <div class="text-[10px] text-ink-400">Rp/kg</div>
                </div>
            </a>
        @empty
            <p class="card py-10 text-center text-ink-600 sm:col-span-2">Tidak ada bahan yang cocok.</p>
        @endforelse
    </div>
    <div class="card hidden overflow-x-auto md:block">
        <table class="table-std">
            <thead><tr><th>Kode</th><th>Bahan</th><th>Kategori</th><th>Basis</th>
                @foreach ($nutrisi->take(9) as $n)<th class="num" title="{{ $n->nama }}">{{ $n->kode }}<div class="normal-case font-normal">{{ $n->satuan }}</div></th>@endforeach
                <th class="num">Harga</th><th>Sumber</th><th>Data</th></tr></thead>
            <tbody>
            @forelse ($bahan as $b)
                <tr>
                    <td class="text-xs font-mono">{{ $b->kode }}</td>
                    @php($w = $V::warna($b->kategori?->kode, $b->id))
                    <td class="min-w-[14rem]"><div class="flex items-center gap-2.5"><span class="tile h-8 w-8 text-[11px]" style="background-color: {{ $w }}; color: {{ $V::terang($w) ? '#12212c' : '#fff' }}">{{ $V::monogram($b->nama) }}</span><div><a href="{{ route('bahan.show', $b) }}" class="font-semibold hover:underline">{{ $b->nama }}</a>@if ($b->nama_latin)<div class="text-xs italic text-ink-600">{{ $b->nama_latin }}</div>@endif @unless ($b->aktif)<span class="badge-gray">nonaktif</span>@endunless</div></div></td>
                    <td class="text-xs">{{ $b->kategori?->nama }}</td>
                    <td><span class="badge-gray">{{ $b->basis }}</span></td>
                    @foreach ($nutrisi->take(9) as $n)
                        @php($v = $b->nilai($n->kode))
                        <td class="num text-xs {{ $v === null ? 'text-ink-200' : '' }}">{{ $v === null ? '—' : $A::f($v, $n->satuan === '%' ? 2 : 0) }}</td>
                    @endforeach
                    <td class="num text-xs">{{ $A::f($b->harga_per_kg, 0) }}</td>
                    <td class="text-xs">{{ $b->referensi?->kode ?? $b->sumber }}{{ $b->tahun ? ' ('.$b->tahun.')' : '' }}</td>
                    <td><x-verif-badge :ok="! $b->punyaDataBelumTerverifikasi()"/></td>
                </tr>
            @empty
                <tr><td colspan="20" class="py-10 text-center text-ink-600">Tidak ada bahan yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $bahan->links() }}</div>
</x-app-layout>
