<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#12212c">
    <title>FeedFormulation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden flex-col justify-between overflow-hidden bg-ink-900 p-12 text-white lg:flex">
        <a href="/" class="font-brand text-2xl tracking-wide text-sun-400">FEEDFORMULATION</a>
        <div class="relative z-10">
            <h1 class="font-display text-7xl uppercase leading-[0.92]">Ransum presisi,<br><span class="text-sun-400">biaya minimum.</span></h1>
            <p class="mt-5 max-w-md text-white/70">Linear Programming dan Trial &amp; Error interaktif dalam satu workspace — lengkap dengan referensi ilmiah, snapshot data, dan laporan PDF/Excel.</p>
        </div>
        {{-- "Isi karung" dekoratif --}}
        <div class="relative z-10 flex h-16 overflow-hidden rounded-xl">
            <div class="tex w-[45%] bg-leaf-600"></div><div class="tex w-[15%] bg-sun-400"></div><div class="tex w-[10%] bg-clay-500"></div>
            <div class="tex w-[6%] bg-sun-200"></div><div class="tex w-[10%] bg-sea-700"></div><div class="tex w-[12%] bg-sea-400"></div><div class="tex w-[2%] bg-ink-200"></div>
        </div>
        <p class="relative z-10 text-xs text-white/50">Kelompok 7 · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan UB</p>
    </div>
    <div class="flex flex-col items-center justify-center bg-paper px-5 py-12">
        <a href="/" class="mb-8 font-brand text-2xl tracking-wide text-ink-900 lg:hidden">FEED<span class="text-leaf-700">FORMULATION</span></a>
        <div class="card card-body w-full max-w-md sm:p-8">
            {{ $slot }}
        </div>
    </div>
</div>
</body>
</html>
