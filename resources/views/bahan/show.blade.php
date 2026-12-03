@php
    $A = \App\Support\Angka::class;
    $V = \App\Support\Visual::class;
    $bk = $bahan->nilai('BK');
    $warna = $V::warna($bahan->kategori?->kode, 0);
    $gelap = ! $V::terang($warna);
    $basisLabel = $bahan->basis === 'DM' ? 'basis BK' : 'basis as-fed';
    $baris = $nutrisi->map(function ($n) use ($bahan) {
        $k = $bahan->komposisi->firstWhere('nutrisi_id', $n->id);
        return ['n' => $n, 'k' => $k, 'v' => $k?->nilai];
    });
    $ada = $baris->filter(fn ($r) => $r['v'] !== null);
    $kosong = $baris->filter(fn ($r) => $r['v'] === null);
    $konversi = function ($r) use ($bahan, $bk) {
        $v = $r['v'];
        if ($v === null || $r['n']->kode === 'BK') {
            return [null, null];
        }
        $af = $bahan->basis === 'AF' ? $v : ($bk ? $v * $bk / 100 : null);
        $dm = $bahan->basis === 'DM' ? $v : ($bk ? $v / ($bk / 100) : null);

        return [$af, $dm];
    };
@endphp
<x-app-layout :title="$bahan->nama">
    {{-- ============ HERO ============ --}}
    <section class="tex relative -mx-4 -mt-6 px-4 pb-6 pt-5 sm:mx-0 sm:mt-0 sm:rounded-3xl sm:px-8 sm:pb-8 sm:pt-7 {{ $gelap ? 'text-white' : 'text-ink-900' }}" style="background-color: {{ $warna }}">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('bahan.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold {{ $gelap ? 'text-white/90 hover:text-white' : 'text-ink-900/80 hover:text-ink-900' }}"><x-icon name="back" class="h-5 w-5"/> Bahan pakan</a>
            <div class="flex flex-wrap justify-end gap-2">
                @can('verifikasi data')
                    <form method="POST" action="{{ route('bahan.verifikasi', $bahan) }}">@csrf
                        <input type="hidden" name="terverifikasi" value="{{ $bahan->punyaDataBelumTerverifikasi() ? 1 : 0 }}">
                        <button class="btn btn-sm border-2 {{ $gelap ? 'border-white/80 text-white hover:bg-white/10' : 'border-ink-900 hover:bg-ink-900/5' }}" title="{{ $bahan->punyaDataBelumTerverifikasi() ? 'Tandai semua nilai terverifikasi' : 'Cabut verifikasi' }}"><x-icon name="check" class="h-4 w-4"/> <span class="hidden sm:inline">{{ $bahan->punyaDataBelumTerverifikasi() ? 'Verifikasi' : 'Cabut verifikasi' }}</span></button>
                    </form>
                @endcan
                @can('kelola data master')
                    <a href="{{ route('bahan.edit', $bahan) }}" class="btn btn-sm border-2 {{ $gelap ? 'border-white/80 text-white hover:bg-white/10' : 'border-ink-900 hover:bg-ink-900/5' }}">Edit</a>
                    <form method="POST" action="{{ route('bahan.destroy', $bahan) }}" onsubmit="return confirm('Hapus bahan ini? Formulasi lama tidak terpengaruh (snapshot).')">@csrf @method('DELETE')
                        <button class="btn btn-sm border-2 {{ $gelap ? 'border-white/80 text-white hover:bg-white/10' : 'border-ink-900 hover:bg-ink-900/5' }}" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4"/></button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <span class="badge-dark rounded-md px-2 py-1">{{ $bahan->kode }}</span>
            <span class="rounded-md bg-sun-400 px-2 py-1 text-xs font-bold uppercase tracking-wide text-ink-900">{{ $bahan->kategori?->nama }}</span>
            @unless ($bahan->aktif)<span class="rounded-md bg-rose-600 px-2 py-1 text-xs font-bold uppercase text-white">Nonaktif</span>@endunless
        </div>
        <h1 class="mt-3 max-w-4xl font-brand text-4xl uppercase leading-[0.95] sm:text-6xl">{{ $bahan->nama }}</h1>
        @if ($bahan->nama_latin)<p class="mt-2 text-sm italic opacity-80">{{ $bahan->nama_latin }}</p>@endif

        <div class="mt-5 grid max-w-3xl grid-cols-3 overflow-hidden rounded-xl border-2 {{ $gelap ? 'border-white/80' : 'border-ink-900' }}">
            @foreach ([['BK', $bk !== null ? $A::f($bk, 2).'%' : '—'], ['PK', $bahan->nilai('PK') !== null ? $A::f($bahan->nilai('PK'), 2).'%' : '—'], ['Harga as-fed', $A::rp($bahan->harga_per_kg, 0)]] as $i => [$l, $v])
                <div class="px-3 py-2.5 sm:px-4 {{ $i ? 'border-l-2 '.($gelap ? 'border-white/80' : 'border-ink-900') : '' }}">
                    <div class="text-xs opacity-80">{{ $l }}</div>
                    <div class="truncate font-mono text-lg font-extrabold sm:text-2xl">{{ $v }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- ============ ANALISA NUTRISI ============ --}}
        <section class="overflow-hidden rounded-2xl border-[3px] border-ink-900 bg-white lg:col-span-2">
            <div class="flex items-center justify-between gap-3 bg-ink-900 px-4 py-3 sm:px-5">
                <span class="font-brand text-lg tracking-wide text-sun-400">ANALISA NUTRISI</span>
                <span class="text-xs text-white/80">{{ $basisLabel }} · {{ $ada->count() }}/{{ $baris->count() }} terisi</span>
            </div>
            <div class="divide-y divide-ink-900/[0.07] px-4 sm:px-5">
                @foreach ($ada as $r)
                    @php([$af, $dm] = $konversi($r))
                    <div class="py-3">
                        <div class="flex items-end">
                            <span class="whitespace-nowrap font-semibold">{{ $r['n']->nama }}</span>
                            <span class="leader"></span>
                            <span class="whitespace-nowrap font-mono text-lg font-extrabold">{{ $A::f($r['v'], 2) }} <span class="text-xs font-bold text-ink-600">{{ $r['n']->satuan }}</span></span>
                        </div>
                        <div class="mt-0.5 flex items-start justify-between gap-3 text-xs">
                            <span class="text-ink-600">{{ $r['k']->referensi?->kode ?? $r['k']->sumber_ref ?? '—' }}
                                @if ($af !== null && $dm !== null)<span class="ml-1 font-mono text-ink-400">· AF {{ $A::f($af, 2) }} · BK {{ $A::f($dm, 2) }}</span>@endif
                            </span>
                            <span class="whitespace-nowrap font-semibold {{ $r['k']->terverifikasi ? 'text-leaf-700' : 'text-rose-700' }}">{{ $r['k']->terverifikasi ? 'Terverifikasi' : 'Belum terverifikasi' }}</span>
                        </div>
                    </div>
                @endforeach
                @if ($ada->isEmpty())<p class="py-6 text-center text-sm text-ink-600">Belum ada data nutrisi.</p>@endif
            </div>
            @if ($kosong->isNotEmpty())
                <details class="border-t-2 border-ink-900 px-4 py-3 text-sm sm:px-5">
                    <summary class="cursor-pointer font-semibold text-ink-700">{{ $kosong->count() }} nutrisi tidak tersedia di sumber (bukan nol)</summary>
                    <p class="mt-2 text-ink-600">{{ $kosong->map(fn ($r) => $r['n']->nama)->join(', ') }}</p>
                </details>
            @endif
        </section>

        {{-- ============ INFORMASI ============ --}}
        <aside class="space-y-4">
            <div class="card card-body text-sm">
                <h2 class="card-title mb-3">Informasi</h2>
                <dl class="divide-y divide-ink-900/[0.07]">
                    @foreach (array_filter([
                        'Basis data' => \App\Models\BahanPakan::BASIS[$bahan->basis],
                        'Harga' => $A::rp($bahan->harga_per_kg).'/kg as-fed',
                        'Harga per kg BK' => $bk ? $A::rp($bahan->harga_per_kg / ($bk / 100)) : null,
                        'Batas penggunaan' => $A::f($bahan->batas_min_default, 2).' – '.$A::f($bahan->batas_maks_default, 2).' %',
                        'Satuan' => $bahan->satuan_default,
                        'Sumber utama' => trim(($bahan->referensi?->kode ?? $bahan->sumber).' '.($bahan->tahun ? '('.$bahan->tahun.')' : '')),
                    ], fn ($v) => $v !== null) as $l => $v)
                        <div class="flex justify-between gap-3 py-2"><dt class="text-ink-600">{{ $l }}</dt><dd class="text-right font-semibold">{{ $v }}</dd></div>
                    @endforeach
                </dl>
                @if ($bahan->referensi)<p class="mt-3 text-xs text-ink-600">{{ $bahan->referensi->sitasi() }}</p>@endif
                @if ($bahan->deskripsi)<p class="mt-3 rounded-xl bg-paper p-3">{{ $bahan->deskripsi }}</p>@endif
            </div>
            @can('jalankan simulasi')
                <a href="{{ route('formulasi.workspace') }}" class="btn-primary btn-lg hidden w-full lg:flex">Pakai di formulasi baru</a>
            @endcan
        </aside>
    </div>

    @can('jalankan simulasi')
        <div class="sticky bottom-[calc(5rem+env(safe-area-inset-bottom))] z-20 mt-6 lg:hidden">
            <a href="{{ route('formulasi.workspace') }}" class="btn-primary btn-lg w-full shadow-lg">Pakai di formulasi baru</a>
        </div>
    @endcan
</x-app-layout>
