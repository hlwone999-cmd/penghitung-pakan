<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#12212c">
    <title>{{ isset($title) ? $title.' · ' : '' }}FeedFormulation</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='12' fill='%2312212c'/%3E%3Crect x='10' y='12' width='28' height='7' rx='2' fill='%23f2c230'/%3E%3Crect x='10' y='22' width='18' height='7' rx='2' fill='%2322803f'/%3E%3Crect x='10' y='32' width='10' height='7' rx='2' fill='%2379acd6'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
@php
    $u = Auth::user();
    $inisial = collect(preg_split('/\s+/', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
    $peran = $u->getRoleNames()->map(fn ($r) => ucfirst($r))->join(', ') ?: 'Tanpa peran';
    $on = fn ($p) => request()->routeIs($p);
    $top = fn ($p) => $on($p) ? 'nav-top nav-top-active' : 'nav-top';
    $lainnya = collect([
        ['perbandingan.*', 'perbandingan.index', 'compare', 'Perbandingan', 'lihat riwayat formulasi'],
        ['nutrisi.*', 'nutrisi.index', 'beaker', 'Atribut nutrisi', 'lihat data referensi'],
        ['admin.users.*', 'admin.users.index', 'users', 'Pengguna', 'kelola pengguna'],
        ['admin.roles.*', 'admin.roles.index', 'shield', 'Peran & izin', 'kelola peran'],
        ['admin.audit.*', 'admin.audit.index', 'list', 'Audit log', 'lihat audit log'],
    ])->filter(fn ($l) => $u->can($l[4]));
@endphp
<div x-data="{ menu: false }" class="min-h-screen pb-[calc(5rem+env(safe-area-inset-bottom))] lg:pb-0">
    {{-- ================= Bilah atas ================= --}}
    <header class="sticky top-0 z-30 bg-ink-900 text-white">
        <div class="mx-auto flex h-16 max-w-[1440px] items-center gap-6 px-4 sm:px-6 lg:h-[70px] lg:px-10">
            <a href="{{ route('dashboard') }}" class="font-brand text-xl tracking-wide text-sun-400 sm:text-2xl">FEEDFORMULATION</a>

            <nav class="hidden flex-1 items-center gap-1 lg:flex">
                <a href="{{ route('dashboard') }}" class="{{ $top('dashboard') }}">Dashboard</a>
                @can('lihat data referensi')
                    <a href="{{ route('bahan.index') }}" class="{{ $top('bahan.*') }}">Bahan pakan</a>
                    <a href="{{ route('ternak.index') }}" class="{{ $top(['ternak.*', 'kebutuhan.*']) }}">Ternak &amp; kebutuhan</a>
                @endcan
                @can('jalankan simulasi')
                    <a href="{{ route('formulasi.workspace') }}" class="{{ $top('formulasi.workspace') }}">Formulasi</a>
                @endcan
                @can('lihat riwayat formulasi')
                    <a href="{{ route('formulasi.index') }}" class="{{ $top(['formulasi.index', 'formulasi.show']) }}">Riwayat</a>
                @endcan
                @can('lihat data referensi')
                    <a href="{{ route('referensi.index') }}" class="{{ $top('referensi.*') }}">Referensi</a>
                @endcan
                @if ($lainnya->isNotEmpty())
                    <div x-data="{ o: false }" class="relative" @click.outside="o=false">
                        @php($aktifLain = $lainnya->contains(fn ($l) => $on($l[0])))
                        <button @click="o=!o" class="{{ $aktifLain ? 'nav-top nav-top-active' : 'nav-top' }} inline-flex items-center gap-1">Lainnya <x-icon name="chevron-down" class="h-4 w-4"/></button>
                        <div x-show="o" x-transition.origin.top.left x-cloak class="absolute left-0 top-full mt-2 w-56 rounded-xl bg-white p-1.5 text-ink-900 shadow-xl ring-1 ring-ink-900/10">
                            @foreach ($lainnya as [$pola, $rute, $ikon, $label])
                                <a href="{{ route($rute) }}" class="nav-menu-link {{ $on($pola) ? 'bg-sun-100' : '' }}"><x-icon :name="$ikon" class="h-4 w-4"/> {{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            <div x-data="{ o: false }" class="relative ml-auto" @click.outside="o=false">
                <button @click="o=!o" class="flex items-center gap-3 rounded-full py-1 pl-1 pr-1 text-sm text-white/85 hover:text-white sm:pr-3" aria-label="Menu akun">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-leaf-600 text-sm font-bold text-white sm:h-10 sm:w-10">{{ $inisial }}</span>
                    <span class="hidden max-w-[14rem] truncate sm:inline">{{ $u->name }} · {{ $peran }}</span>
                </button>
                <div x-show="o" x-transition.origin.top.right x-cloak class="absolute right-0 top-full mt-2 w-60 rounded-xl bg-white p-1.5 text-ink-900 shadow-xl ring-1 ring-ink-900/10">
                    <div class="px-3 py-2"><div class="truncate text-sm font-semibold">{{ $u->name }}</div><div class="truncate text-xs text-ink-600">{{ $u->email }}</div></div>
                    <a href="{{ route('profile.edit') }}" class="nav-menu-link"><x-icon name="user" class="h-4 w-4"/> Profil</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-menu-link w-full"><x-icon name="logout" class="h-4 w-4"/> Keluar</button></form>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
        <x-flash/>
        {{ $slot }}
    </main>
    <footer class="mx-auto max-w-[1440px] px-4 pb-8 text-xs text-ink-400 sm:px-6 lg:px-10">FeedFormulation · Praktikum Manajemen Nutrisi Presisi · Fakultas Peternakan Universitas Brawijaya</footer>

    {{-- ================= Navigasi bawah (HP & tablet) ================= --}}
    @php($bawah = fn ($p) => $on($p) ? 'bg-sun-400 text-ink-900' : 'text-ink-700')
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-ink-900/10 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
        <div class="mx-auto grid h-[4.5rem] max-w-xl grid-cols-5 items-center px-2">
            <a href="{{ route('dashboard') }}" class="nav-bottom"><span class="nav-bottom-ico {{ $bawah('dashboard') }}"><x-icon name="home"/></span>Beranda</a>
            @can('lihat data referensi')
                <a href="{{ route('bahan.index') }}" class="nav-bottom"><span class="nav-bottom-ico {{ $bawah('bahan.*') }}"><x-icon name="layers"/></span>Bahan</a>
            @else
                <span></span>
            @endcan
            @can('jalankan simulasi')
                <a href="{{ route('formulasi.workspace') }}" class="nav-bottom {{ $on('formulasi.workspace') ? 'font-bold text-ink-900' : '' }}"><span class="nav-bottom-ico {{ $bawah('formulasi.workspace') }}"><x-icon name="bars"/></span>Formulasi</a>
            @else
                <span></span>
            @endcan
            @can('lihat riwayat formulasi')
                <a href="{{ route('formulasi.index') }}" class="nav-bottom"><span class="nav-bottom-ico {{ $bawah(['formulasi.index', 'formulasi.show']) }}"><x-icon name="history"/></span>Riwayat</a>
            @else
                <span></span>
            @endcan
            <button @click="menu=true" class="nav-bottom"><span class="nav-bottom-ico"><x-icon name="menu"/></span>Menu</button>
        </div>
    </nav>

    {{-- Lembar menu lengkap (HP & tablet) --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-40 lg:hidden" @keydown.escape.window="menu=false">
        <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-ink-950/50" @click="menu=false"></div>
        <div x-show="menu" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-y-full"
             class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
            <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink-100"></div>
            <div class="grid gap-1">
                @can('lihat data referensi')
                    <a href="{{ route('ternak.index') }}" class="nav-menu-link"><x-icon name="cow" class="h-4 w-4"/> Ternak &amp; kebutuhan</a>
                    <a href="{{ route('referensi.index') }}" class="nav-menu-link"><x-icon name="book" class="h-4 w-4"/> Referensi</a>
                @endcan
                @foreach ($lainnya as [$pola, $rute, $ikon, $label])
                    <a href="{{ route($rute) }}" class="nav-menu-link"><x-icon :name="$ikon" class="h-4 w-4"/> {{ $label }}</a>
                @endforeach
                <a href="{{ route('profile.edit') }}" class="nav-menu-link"><x-icon name="user" class="h-4 w-4"/> Profil</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-menu-link w-full"><x-icon name="logout" class="h-4 w-4"/> Keluar</button></form>
            </div>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
