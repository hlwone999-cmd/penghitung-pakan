@php($A = \App\Support\Angka::class)
@php($trenData = $tren->map(fn ($f) => ['l' => '#'.$f->id, 'v' => $f->biaya_per_kg, 'm' => $f->metode, 'n' => $f->nama])->values())
<x-app-layout title="Dashboard">
    <section class="tex-dark relative -mx-4 -mt-6 mb-6 overflow-hidden bg-ink-900 px-4 pb-7 pt-6 text-white sm:mx-0 sm:mt-0 sm:rounded-3xl sm:px-8 sm:py-8">
        <div class="eyebrow text-sun-400">Dashboard · {{ now()->translatedFormat('d F Y') }}</div>
        <h1 class="mt-2 font-display text-4xl uppercase leading-[0.95] sm:text-6xl">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}.<span class="block text-sun-400">Racik ransum hari ini.</span></h1>
        <p class="mt-3 max-w-xl text-sm text-white/75">Ringkasan database dan aktivitas formulasi.</p>
        @can('jalankan simulasi')
            <a href="{{ route('formulasi.workspace') }}" class="btn btn-lg mt-5 bg-sun-400 text-ink-900 hover:bg-sun-300"><x-icon name="plus" class="w-4 h-4"/> Formulasi baru</a>
        @endcan
    </section>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ([
            ['leaf', 'Bahan pakan', $jumlahBahan, route('bahan.index'), 'bg-leaf-100 text-leaf-700'],
            ['cow', 'Jenis ternak', $jumlahTernak, route('ternak.index'), 'bg-sun-300 text-ink-900'],
            ['history', 'Formulasi', $jumlahFormulasi, auth()->user()->can('lihat riwayat formulasi') ? route('formulasi.index') : null, 'bg-sea-300/40 text-sea-700'],
            ['book', 'Referensi ilmiah', $jumlahReferensi, route('referensi.index'), 'bg-ink-900 text-sun-400'],
        ] as [$icon, $label, $val, $url, $cls])
            <a @if ($url) href="{{ $url }}" @endif class="card card-body flex items-center gap-4 transition hover:-translate-y-0.5 hover:ring-ink-900">
                <div class="tex grid h-12 w-12 shrink-0 place-items-center rounded-xl {{ $cls }}"><x-icon :name="$icon" class="w-6 h-6"/></div>
                <div class="min-w-0"><div class="font-mono text-3xl font-extrabold leading-none">{{ $val }}</div><div class="mt-1 text-sm text-ink-600">{{ $label }}</div></div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card card-body min-w-0 xl:col-span-2">
            <div class="flex items-center justify-between"><h2 class="card-title">Tren biaya formulasi terakhir (Rp/kg as-fed)</h2></div>
            @if ($tren->count())
                <div class="mt-3 h-64"><canvas id="trenChart"></canvas></div>
            @else
                <p class="mt-6 text-center text-ink-600">Belum ada formulasi tersimpan.</p>
            @endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach (['LP' => 'Linear Programming', 'TRIAL' => 'Trial & Error'] as $k => $label)
                    @php($st = $statBiaya->get($k))
                    <div class="rounded-xl bg-paper p-3 text-sm">
                        <span class="mr-1 inline-block h-2.5 w-2.5 rounded-sm" style="background: {{ $k === 'LP' ? '#12212c' : '#f2c230' }}"></span>
                        <div class="font-semibold">{{ $label }}</div>
                        <div class="muted">{{ $st->jumlah ?? 0 }} formulasi · rata-rata {{ $A::rp($st->rata ?? null) }} · terendah {{ $A::rp($st->minimum ?? null) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card card-body">
            <h2 class="card-title">Database bahan per kategori</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($kategori as $k)
                    <li>
                        <div class="flex justify-between text-sm"><a href="{{ route('bahan.index', ['kategori' => $k->id]) }}" class="hover:underline">{{ $k->nama }}</a><b>{{ $k->bahan_count }}</b></div>
                        <div class="mt-1 h-1.5 rounded bg-ink-100"><div class="h-1.5 rounded bg-leaf-600" style="width: {{ $jumlahBahan ? $k->bahan_count / $jumlahBahan * 100 : 0 }}%"></div></div>
                    </li>
                @endforeach
            </ul>
            <div class="tex-sun mt-5 rounded-xl bg-sun-400 p-3 text-sm text-ink-900">
                <b class="font-mono text-lg">{{ $persenTerverifikasi }}%</b> nilai nutrisi terverifikasi. Data belum terverifikasi ditandai dan dimunculkan sebagai peringatan saat formulasi.
            </div>
        </div>
    </div>

    <div class="mt-6 card min-w-0">
        <div class="card-body pb-2 flex items-center justify-between"><h2 class="card-title">Formulasi terbaru</h2>@can('lihat riwayat formulasi')<a href="{{ route('formulasi.index') }}" class="link text-sm">Lihat semua →</a>@endcan</div>
        <div class="overflow-x-auto">
            <table class="table-std table-cards">
                <thead><tr><th>Nama</th><th>Ternak / Fase</th><th>Metode</th><th>Status</th><th class="num">Rp/kg AF</th><th>Tanggal</th></tr></thead>
                <tbody>
                @forelse ($terbaru as $f)
                    <tr><td class="cell-main"><a class="link" href="{{ route('formulasi.show', $f) }}">{{ $f->nama }}</a></td><td class="text-xs" data-label="Ternak">{{ $f->snapshot_data['ternak']['nama'] ?? '' }} · {{ $f->snapshot_data['fase']['nama_fase'] ?? '' }}</td>
                        <td data-label="Metode"><x-metode-badge :metode="$f->metode"/></td><td data-label="Status"><x-status-badge :status="$f->status"/></td><td class="num" data-label="Rp/kg AF">{{ $A::rp($f->biaya_per_kg) }}</td><td class="text-xs" data-label="Dibuat">{{ $f->created_at->diffForHumans() }}</td></tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-600">Belum ada formulasi. @can('jalankan simulasi')<a href="{{ route('formulasi.workspace') }}" class="link">Mulai sekarang</a>.@endcan</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($tren->count())
    @push('scripts')
    <script type="module">
        const t = {{ Js::from($trenData) }};
        new Chart(document.getElementById('trenChart'), {
            type: 'bar',
            data: { labels: t.map(x => x.l), datasets: [{ data: t.map(x => x.v), backgroundColor: t.map(x => x.m === 'LP' ? '#12212c' : '#f2c230'), borderRadius: 6, maxBarThickness: 56 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { title: (c) => t[c[0].dataIndex].n, label: (c) => ' ' + rp(c.raw) + ' (' + t[c.dataIndex].m + ')' } } } },
        });
    </script>
    @endpush
    @endif
</x-app-layout>
