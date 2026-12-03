@php($A = \App\Support\Angka::class)
@php($trenData = $tren->map(fn ($f) => ['l' => '#'.$f->id, 'v' => $f->biaya_per_kg, 'm' => $f->metode, 'n' => $f->nama])->values())
<x-app-layout title="Dashboard">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Halo, {{ auth()->user()->name }} 👋</h1>
            <p class="muted">Ringkasan database dan aktivitas formulasi.</p>
        </div>
        @can('jalankan simulasi')
            <a href="{{ route('formulasi.workspace') }}" class="btn-primary px-5 py-2.5"><x-icon name="plus" class="w-4 h-4"/> Formulasi Baru</a>
        @endcan
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['leaf', 'Bahan pakan', $jumlahBahan, route('bahan.index'), 'bg-emerald-100 text-emerald-700'],
            ['cow', 'Jenis ternak', $jumlahTernak, route('ternak.index'), 'bg-amber-100 text-amber-700'],
            ['history', 'Formulasi', $jumlahFormulasi, auth()->user()->can('lihat riwayat formulasi') ? route('formulasi.index') : null, 'bg-sky-100 text-sky-700'],
            ['book', 'Referensi ilmiah', $jumlahReferensi, route('referensi.index'), 'bg-violet-100 text-violet-700'],
        ] as [$icon, $label, $val, $url, $cls])
            <a @if ($url) href="{{ $url }}" @endif class="card card-body flex items-center gap-4 hover:border-emerald-300 transition">
                <div class="grid h-12 w-12 place-items-center rounded-xl {{ $cls }}"><x-icon :name="$icon" class="w-6 h-6"/></div>
                <div><div class="text-2xl font-bold">{{ $val }}</div><div class="muted">{{ $label }}</div></div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card card-body xl:col-span-2">
            <div class="flex items-center justify-between"><h2 class="card-title">Tren biaya formulasi terakhir (Rp/kg as-fed)</h2></div>
            @if ($tren->count())
                <div class="mt-3 h-64"><canvas id="trenChart"></canvas></div>
            @else
                <p class="mt-6 text-center text-stone-500">Belum ada formulasi tersimpan.</p>
            @endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach (['LP' => 'Linear Programming', 'TRIAL' => 'Trial & Error'] as $k => $label)
                    @php($st = $statBiaya->get($k))
                    <div class="rounded-lg bg-stone-50 p-3 text-sm">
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
                        <div class="mt-1 h-1.5 rounded bg-stone-100"><div class="h-1.5 rounded bg-emerald-600" style="width: {{ $jumlahBahan ? $k->bahan_count / $jumlahBahan * 100 : 0 }}%"></div></div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-5 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                <b>{{ $persenTerverifikasi }}%</b> nilai nutrisi terverifikasi. Data belum terverifikasi ditandai dan dimunculkan sebagai peringatan saat formulasi.
            </div>
        </div>
    </div>

    <div class="mt-6 card">
        <div class="card-body pb-2 flex items-center justify-between"><h2 class="card-title">Formulasi terbaru</h2>@can('lihat riwayat formulasi')<a href="{{ route('formulasi.index') }}" class="link text-sm">Lihat semua →</a>@endcan</div>
        <div class="overflow-x-auto">
            <table class="table-std">
                <thead><tr><th>Nama</th><th>Ternak / Fase</th><th>Metode</th><th>Status</th><th class="num">Rp/kg AF</th><th>Tanggal</th></tr></thead>
                <tbody>
                @forelse ($terbaru as $f)
                    <tr><td><a class="link" href="{{ route('formulasi.show', $f) }}">{{ $f->nama }}</a></td><td class="text-xs">{{ $f->snapshot_data['ternak']['nama'] ?? '' }} · {{ $f->snapshot_data['fase']['nama_fase'] ?? '' }}</td>
                        <td><x-metode-badge :metode="$f->metode"/></td><td><x-status-badge :status="$f->status"/></td><td class="num">{{ $A::rp($f->biaya_per_kg) }}</td><td class="text-xs">{{ $f->created_at->diffForHumans() }}</td></tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-stone-500">Belum ada formulasi. @can('jalankan simulasi')<a href="{{ route('formulasi.workspace') }}" class="link">Mulai sekarang</a>.@endcan</td></tr>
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
            data: { labels: t.map(x => x.l), datasets: [{ data: t.map(x => x.v), backgroundColor: t.map(x => x.m === 'LP' ? '#0284c7' : '#7c3aed'), borderRadius: 4 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { title: (c) => t[c[0].dataIndex].n, label: (c) => ' ' + rp(c.raw) + ' (' + t[c.dataIndex].m + ')' } } } },
        });
    </script>
    @endpush
    @endif
</x-app-layout>
