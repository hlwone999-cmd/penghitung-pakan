<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="font-sans">
<div class="min-h-screen lg:grid lg:grid-cols-2">
    {{-- Panel merek: kolom kiri di desktop, blok atas di HP/tablet --}}
    <div class="tex-dark relative flex flex-col justify-between gap-8 overflow-hidden bg-ink-900 px-5 pb-16 pt-[calc(1.5rem+env(safe-area-inset-top))] text-white sm:px-10 sm:pb-20 lg:min-h-screen lg:p-12">
        <a href="/" class="font-brand text-xl tracking-wide text-sun-400 sm:text-2xl">FEEDFORMULATION</a>
        <div class="relative z-10">
            <h1 class="font-display text-[2.6rem] uppercase leading-[0.92] sm:text-6xl lg:text-7xl">Ransum presisi,<br><span class="text-sun-400">biaya minimum.</span></h1>
            <p class="mt-4 max-w-md text-sm text-white/70 sm:text-base">Linear Programming dan Trial &amp; Error interaktif dalam satu workspace — lengkap dengan referensi ilmiah, snapshot data, dan laporan PDF/Excel.</p>
        </div>
        {{-- "Isi karung" dekoratif --}}
        <div class="relative z-10 flex h-10 overflow-hidden rounded-xl sm:h-14 lg:h-16">
            <div class="tex w-[45%] bg-leaf-600"></div><div class="tex w-[15%] bg-sun-400"></div><div class="tex w-[10%] bg-clay-500"></div>
            <div class="tex w-[6%] bg-sun-200"></div><div class="tex w-[10%] bg-sea-700"></div><div class="tex w-[12%] bg-sea-400"></div><div class="tex w-[2%] bg-ink-200"></div>
        </div>
        <p class="relative z-10 hidden text-xs text-white/50 lg:block">Kelompok 7 · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan UB</p>
    </div>

    <div class="relative -mt-8 flex justify-center px-4 pb-10 sm:px-6 lg:mt-0 lg:items-center lg:bg-paper lg:py-12">
        <div class="card w-full max-w-md p-6 shadow-xl shadow-ink-900/5 sm:p-8 lg:shadow-none">
            {{ $slot }}
        </div>
    </div>
</div>
<x-install-prompt/>
</body>
</html>
