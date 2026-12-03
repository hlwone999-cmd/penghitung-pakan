<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}FeedFormulation</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='12' fill='%23065f46'/%3E%3Cpath d='M14 34c0-11 7-18 21-20-1 13-9 20-21 20z' fill='%23a7f3d0'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
<div x-data="{ side: false }" class="min-h-screen lg:flex">
    {{-- Sidebar --}}
    <div x-show="side" x-cloak @click="side=false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>
    <aside :class="side ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 transform bg-emerald-900 transition lg:static lg:translate-x-0 flex flex-col">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 h-16 border-b border-white/10">
            <x-application-logo class="w-9 h-9"/>
            <div>
                <div class="font-bold text-white leading-tight">FeedFormulation</div>
                <div class="text-[11px] text-emerald-200/70">Kelompok 7 · MNP UB</div>
            </div>
        </a>
        @php($r = fn ($p) => request()->routeIs($p) ? 'side-link side-link-active' : 'side-link')
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            <div class="side-head">Utama</div>
            <a href="{{ route('dashboard') }}" class="{{ $r('dashboard') }}"><x-icon name="home"/> Dashboard</a>
            @can('jalankan simulasi')
                <a href="{{ route('formulasi.workspace') }}" class="{{ $r('formulasi.workspace') }}"><x-icon name="calc"/> Formulasi Baru</a>
            @endcan
            @can('lihat riwayat formulasi')
                <a href="{{ route('formulasi.index') }}" class="{{ $r(['formulasi.index', 'formulasi.show']) }}"><x-icon name="history"/> Riwayat Formulasi</a>
                <a href="{{ route('perbandingan.index') }}" class="{{ $r('perbandingan.*') }}"><x-icon name="compare"/> Perbandingan</a>
            @endcan

            @can('lihat data referensi')
                <div class="side-head">Database</div>
                <a href="{{ route('bahan.index') }}" class="{{ $r('bahan.*') }}"><x-icon name="leaf"/> Bahan Pakan</a>
                <a href="{{ route('ternak.index') }}" class="{{ $r(['ternak.*', 'kebutuhan.*']) }}"><x-icon name="cow"/> Ternak & Kebutuhan</a>
                <a href="{{ route('nutrisi.index') }}" class="{{ $r('nutrisi.*') }}"><x-icon name="beaker"/> Atribut Nutrisi</a>
                <a href="{{ route('referensi.index') }}" class="{{ $r('referensi.*') }}"><x-icon name="book"/> Referensi Ilmiah</a>
            @endcan

            @canany(['kelola pengguna', 'kelola peran', 'lihat audit log'])
                <div class="side-head">Administrasi</div>
                @can('kelola pengguna')<a href="{{ route('admin.users.index') }}" class="{{ $r('admin.users.*') }}"><x-icon name="users"/> Pengguna</a>@endcan
                @can('kelola peran')<a href="{{ route('admin.roles.index') }}" class="{{ $r('admin.roles.*') }}"><x-icon name="shield"/> Peran & Izin</a>@endcan
                @can('lihat audit log')<a href="{{ route('admin.audit.index') }}" class="{{ $r('admin.audit.*') }}"><x-icon name="list"/> Audit Log</a>@endcan
            @endcanany
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-white/10">
                <div class="grid h-9 w-9 place-items-center rounded-full bg-emerald-600 text-sm font-bold text-white">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</div>
                <div class="min-w-0">
                    <div class="truncate text-sm font-semibold text-white">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-emerald-200/70">{{ Auth::user()->getRoleNames()->join(', ') ?: 'tanpa peran' }}</div>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button class="side-link w-full"><x-icon name="logout"/> Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Konten --}}
    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur lg:hidden">
            <button @click="side=true" class="rounded-lg p-2 hover:bg-stone-100" aria-label="Menu"><x-icon name="menu"/></button>
            <span class="font-bold text-emerald-900">FeedFormulation</span>
        </header>
        <main class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8">
            <x-flash/>
            {{ $slot }}
        </main>
        <footer class="px-8 pb-6 text-xs text-stone-400">FeedFormulation · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan Universitas Brawijaya</footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
