<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => null])
</head>
<body class="font-sans">
{{-- ================= Hero gelap ================= --}}
<section class="tex-dark bg-ink-900 text-white">
    <header class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-5 pb-4 pt-[calc(1.25rem+env(safe-area-inset-top))] sm:px-8">
        <a href="/" class="font-brand text-lg tracking-wide text-sun-400 sm:text-2xl">FEEDFORMULATION</a>
        <nav class="flex items-center gap-2">
            <a href="{{ route('login') }}" class="btn btn-sm border-2 border-white/70 text-white hover:bg-white/10 sm:btn">Masuk</a>
            @if (Route::has('register'))<a href="{{ route('register') }}" class="btn btn-sm bg-sun-400 text-ink-900 hover:bg-sun-300 sm:btn">Daftar</a>@endif
        </nav>
    </header>

    <div class="mx-auto grid max-w-6xl items-end gap-10 px-5 pb-12 pt-8 sm:px-8 sm:pb-16 sm:pt-14 lg:grid-cols-[1.25fr_1fr]">
        <div>
            <span class="chip bg-white/10 text-white">Ruminansia &amp; Non-ruminansia</span>
            <h1 class="mt-4 font-display text-[2.9rem] uppercase leading-[0.92] sm:text-7xl">Susun ransum yang<br><span class="text-leaf-400">memenuhi kebutuhan</span><br>dengan <span class="text-sun-400">biaya terendah.</span></h1>
            <p class="mt-5 max-w-xl text-base text-white/75 sm:text-lg">Optimasi Linear Programming, simulasi Trial &amp; Error real-time, perbandingan hasil, dan laporan yang tertelusur ke referensi ilmiah (NRC, Feedipedia, SNI, Hartadi dkk.).</p>
            <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="btn btn-lg bg-sun-400 text-ink-900 hover:bg-sun-300"><x-icon name="play" class="h-5 w-5"/> Mulai formulasi</a>
                <button type="button" x-data @click="$dispatch('pasang-aplikasi')" class="hide-standalone btn btn-lg border-2 border-white/70 text-white hover:bg-white/10"><x-icon name="download" class="h-5 w-5"/> Pasang aplikasi</button>
            </div>
        </div>

        {{-- Contoh "label ransum" dekoratif --}}
        <div class="panel-sun hidden rotate-[-2deg] p-5 text-ink-900 shadow-2xl sm:block">
            <div class="overflow-hidden rounded-2xl border-[3px] border-ink-900 bg-white">
                <div class="flex items-center justify-between bg-ink-900 px-4 py-2.5"><span class="font-brand text-sun-400">LABEL RANSUM</span><span class="font-mono text-xs text-white/80">FF-0001 · BK</span></div>
                <div class="space-y-2 px-4 py-3 text-sm">
                    @foreach ([['Protein kasar', '13,00 %'], ['TDN', '63,00 %'], ['Kalsium', '0,71 %'], ['Fosfor', '0,28 %']] as [$l, $v])
                        <div class="flex items-end"><span class="font-semibold">{{ $l }}</span><span class="leader"></span><span class="font-mono font-extrabold">{{ $v }}</span></div>
                    @endforeach
                </div>
                <div class="flex h-9 border-t-[3px] border-ink-900">
                    <div class="tex w-[30%] bg-leaf-600"></div><div class="tex w-[26%] bg-leaf-400"></div><div class="tex w-[18%] bg-sun-400"></div><div class="tex w-[25%] bg-sea-700"></div><div class="tex w-[1%] bg-ink-200"></div>
                </div>
            </div>
            <div class="mt-4 flex items-end justify-between">
                <span class="text-sm font-semibold">Harga per kg BK</span>
                <span class="font-mono text-4xl font-extrabold">Rp 2.220</span>
            </div>
        </div>
    </div>
    {{-- Isi karung dekoratif --}}
    <div class="flex h-3 sm:h-4">
        <div class="tex w-[45%] bg-leaf-600"></div><div class="tex w-[15%] bg-sun-400"></div><div class="tex w-[10%] bg-clay-500"></div>
        <div class="tex w-[6%] bg-sun-200"></div><div class="tex w-[10%] bg-sea-700"></div><div class="tex w-[12%] bg-sea-400"></div><div class="tex w-[2%] bg-ink-200"></div>
    </div>
</section>

{{-- ================= Fitur ================= --}}
<section class="mx-auto max-w-6xl px-5 py-12 sm:px-8 sm:py-16">
    <h2 class="page-title">Satu workspace,<span class="page-title-accent block">semua alat formulasi.</span></h2>
    <div class="mt-8 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
        @foreach ([
            ['calc', 'Linear Programming', 'Minimisasi biaya dengan simplex dua fase + diagnosis kendala infeasible.', 'bg-ink-900 text-sun-400'],
            ['sparkles', 'Trial & Error Advance', 'Slider real-time, kunci bahan, auto-normalisasi 100%, indikator warna.', 'bg-sun-400 text-ink-900'],
            ['compare', 'Perbandingan', 'LP vs Trial atau antar sesi, side-by-side dengan selisih.', 'bg-leaf-600 text-white'],
            ['shield', 'Reproduktibel', 'Snapshot JSON data nutrisi & harga di setiap formulasi.', 'bg-sea-700 text-white'],
            ['book', 'Referensi Ilmiah', 'Setiap nilai tertaut sumber & status verifikasi.', 'bg-clay-500 text-white'],
            ['download', 'PDF & Excel', 'Laporan lengkap dengan grafik dan sitasi.', 'bg-ink-900 text-white'],
        ] as [$i, $t, $d, $c])
            <div class="card card-body flex gap-4">
                <div class="tex grid h-12 w-12 shrink-0 place-items-center rounded-xl {{ $c }}"><x-icon :name="$i" class="h-6 w-6"/></div>
                <div class="min-w-0">
                    <div class="card-title">{{ $t }}</div>
                    <div class="mt-1 text-sm text-ink-600">{{ $d }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>
<footer class="mx-auto max-w-6xl border-t border-ink-900/10 px-5 py-8 pb-[calc(2rem+env(safe-area-inset-bottom))] text-sm text-ink-400 sm:px-8">Kelompok 7 · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan Universitas Brawijaya</footer>
<x-install-prompt/>
</body>
</html>
