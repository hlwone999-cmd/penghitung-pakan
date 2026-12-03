<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>FeedFormulation</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between bg-emerald-900 p-12 text-emerald-50">
        <a href="/" class="flex items-center gap-3"><x-application-logo class="w-11 h-11"/><span class="text-xl font-bold">FeedFormulation</span></a>
        <div>
            <h1 class="text-4xl font-bold leading-tight text-white">Formulasi ransum presisi,<br>biaya minimum.</h1>
            <p class="mt-4 max-w-md text-emerald-100/80">Linear Programming dan Trial &amp; Error interaktif dalam satu workspace — lengkap dengan referensi ilmiah, snapshot data, dan laporan PDF/Excel.</p>
        </div>
        <p class="text-xs text-emerald-200/60">Kelompok 7 · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan UB</p>
    </div>
    <div class="flex flex-col items-center justify-center px-6 py-12 bg-stone-50">
        <a href="/" class="lg:hidden mb-6 flex items-center gap-2"><x-application-logo class="w-10 h-10"/><span class="text-lg font-bold text-emerald-900">FeedFormulation</span></a>
        <div class="w-full max-w-md card card-body">
            {{ $slot }}
        </div>
    </div>
</div>
</body>
</html>
