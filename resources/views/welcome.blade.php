<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FeedFormulation — Formulasi Ransum Ternak</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
<header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
    <div class="flex items-center gap-3"><x-application-logo class="w-10 h-10"/><span class="text-lg font-bold text-emerald-900">FeedFormulation</span></div>
    <nav class="flex items-center gap-2">
        <a href="{{ route('login') }}" class="btn-secondary">Masuk</a>
        @if (Route::has('register'))<a href="{{ route('register') }}" class="btn-primary">Daftar</a>@endif
    </nav>
</header>
<section class="mx-auto max-w-6xl px-6 pt-10 pb-16 grid lg:grid-cols-2 gap-12 items-center">
    <div>
        <span class="badge-green">Ruminansia &amp; Non-ruminansia</span>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-stone-900 leading-tight">Susun ransum yang <span class="text-emerald-700">memenuhi kebutuhan</span> dengan <span class="text-amber-600">biaya terendah</span>.</h1>
        <p class="mt-5 text-lg text-stone-600">Optimasi Linear Programming, simulasi Trial &amp; Error real-time, perbandingan hasil, dan laporan yang tertelusur ke referensi ilmiah (NRC, Feedipedia, SNI, Hartadi dkk.).</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('login') }}" class="btn-primary text-base px-5 py-3"><x-icon name="play"/> Mulai Formulasi</a>
        </div>
    </div>
    <div class="card card-body grid grid-cols-2 gap-4">
        @foreach ([
            ['calc', 'Linear Programming', 'Minimisasi biaya dengan simplex dua fase + diagnosis kendala infeasible.'],
            ['sparkles', 'Trial & Error Advance', 'Slider real-time, kunci bahan, auto-normalisasi 100%, indikator warna.'],
            ['compare', 'Perbandingan', 'LP vs Trial atau antar sesi, side-by-side dengan selisih.'],
            ['shield', 'Reproduktibel', 'Snapshot JSON data nutrisi & harga di setiap formulasi.'],
            ['book', 'Referensi Ilmiah', 'Setiap nilai tertaut sumber & status verifikasi.'],
            ['download', 'PDF & Excel', 'Laporan lengkap dengan grafik dan sitasi.'],
        ] as [$i, $t, $d])
            <div class="rounded-lg bg-stone-50 p-4">
                <x-icon :name="$i" class="w-6 h-6 text-emerald-700"/>
                <div class="mt-2 font-semibold text-stone-900">{{ $t }}</div>
                <div class="mt-1 text-sm text-stone-500">{{ $d }}</div>
            </div>
        @endforeach
    </div>
</section>
<footer class="mx-auto max-w-6xl px-6 py-8 text-sm text-stone-400 border-t border-stone-200">Kelompok 7 · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan Universitas Brawijaya</footer>
</body>
</html>
