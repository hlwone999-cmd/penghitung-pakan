@php
$A = \App\Support\Angka::class;
$s = $f->snapshot_data;
$h = $f->hasil_data;
$e = $h['evaluasi'];
$vis = \App\Support\Visual::peta($s['bahan']);
$basisKg = $e['basis'] === 'DM' ? 'BK' : 'as-fed';
$segmen = collect($e['bahan'])->filter(fn ($b) => $b['persen'] > 0)->values();
$skala = max(100, $segmen->sum('persen'));
$chartRows = collect($e['nutrisi'])->filter(fn ($n) => $n['min'] !== null || $n['max'] !== null)->values();
@endphp
<x-app-layout :title="$f->nama">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2"><x-metode-badge :metode="$f->metode"/><x-status-badge :status="$f->status"/><span class="badge-gray">basis {{ $f->basis }}</span></div>
            <h1 class="page-title mt-3">{{ $s['ternak']['nama'] }}<span class="page-title-accent block">{{ preg_replace('/\s*\(P3UB\)$/', '', $s['fase']['nama_fase']) }}</span></h1>
            <p class="mt-2 text-sm text-ink-600"><b class="text-ink-900">{{ $f->nama }}</b> · <span class="font-mono">FF-{{ str_pad($f->id, 4, '0', STR_PAD_LEFT) }}</span> · disusun {{ $f->user?->name }} · {{ $f->created_at->format('d/m/Y H:i:s') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('formulasi.ulang', $f) }}">@csrf<button class="btn-secondary" title="Hitung ulang dari snapshot tersimpan"><x-icon name="refresh" class="w-4 h-4"/> Ulangi dari snapshot</button></form>
            @can('jalankan simulasi')<a class="btn-secondary" href="{{ route('formulasi.workspace', ['dari' => $f->id]) }}"><x-icon name="edit" class="w-4 h-4"/> Buka di workspace</a>@endcan
            @can('export', $f)
                <a class="btn-amber" href="{{ route('laporan.pdf', $f) }}"><x-icon name="download" class="w-4 h-4"/> PDF</a>
                <a class="btn-amber" href="{{ route('laporan.excel', $f) }}"><x-icon name="download" class="w-4 h-4"/> Excel</a>
            @endcan
            @can('delete', $f)
                <form method="POST" action="{{ route('formulasi.destroy', $f) }}" onsubmit="return confirm('Hapus formulasi ini?')">@csrf @method('DELETE')<button class="btn-danger"><x-icon name="trash" class="w-4 h-4"/></button></form>
            @endcan
        </div>
    </div>

    @if ($ulang)
        <div class="mb-6 rounded-xl px-4 py-3 text-sm {{ $ulang['identik'] ? 'bg-leaf-100 text-leaf-800' : 'bg-sun-100 text-ink-900' }}">
            <b>Hasil reproduksi ({{ $ulang['solver'] }}):</b> status {{ $ulang['status'] }}, biaya {{ $A::rp($ulang['biaya'], 4) }}/kg AF, selisih komposisi maksimum {{ $A::f($ulang['selisih_maks']) }}%.
            {{ $ulang['identik'] ? '✓ Identik dengan hasil tersimpan.' : 'Hasil berbeda — periksa versi solver.' }}
        </div>
    @endif

    <div class="panel-sun mb-6 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end sm:p-7">
        <div>
            <div class="text-sm font-semibold text-ink-800">Harga ransum per kg {{ $basisKg }}</div>
            <div class="font-mono text-5xl font-extrabold leading-tight sm:text-7xl">{{ $A::rp($e['biaya']['per_kg_basis'] ?? $e['biaya']['per_kg_af'], 0) }}</div>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="chip bg-ink-900 text-white">{{ $e['memenuhi'] ? 'Semua kebutuhan terpenuhi' : 'Belum memenuhi kebutuhan' }}</span>
                @if (! empty($h['solver']))<span class="chip bg-sun-600/15">Solver {{ $h['solver'] }}</span>@endif
            </div>
        </div>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:text-right">
            <dt class="text-ink-800">Per kg as-fed</dt><dd class="font-mono font-bold">{{ $A::rp($e['biaya']['per_kg_af']) }}</dd>
            <dt class="text-ink-800">Per kg BK</dt><dd class="font-mono font-bold">{{ $A::rp($e['biaya']['per_kg_bk']) }}</dd>
            <dt class="text-ink-800">Batch {{ $A::f($e['jumlah_kg'], 0) }} kg</dt><dd class="font-mono font-bold">{{ $A::rp($e['biaya']['total'], 0) }}</dd>
            <dt class="text-ink-800">BK ransum</dt><dd class="font-mono font-bold">{{ $e['bk_ransum'] !== null ? $A::f($e['bk_ransum'], 2).' %' : '—' }}</dd>
        </dl>
    </div>

    <div class="mb-2 eyebrow">Isi karung · {{ $A::f($e['jumlah_kg'], 0) }} kg {{ $basisKg }}</div>
    <div class="mb-8 flex h-16 overflow-hidden rounded-2xl bg-ink-100 sm:h-20">
        @foreach ($segmen as $b)
            @php($v = $vis[$b['id']] ?? ['bg' => '#9aa3aa', 'fg' => '#fff'])
            @php($w = $b['persen'] / $skala * 100)
            <div class="tex flex min-w-0 flex-col justify-end border-r-2 border-ink-900/80 p-2 last:border-r-0" style="width: {{ $w }}%; background-color: {{ $v['bg'] }}; color: {{ $v['fg'] }}" title="{{ $b['nama'] }} {{ $A::f($b['persen'], 2) }}%">
                @if ($w >= 5)<span class="truncate font-mono text-lg font-extrabold leading-none">{{ $A::f($b['persen'], 1) }}</span>@endif
                @if ($w >= 8)<span class="mt-1 hidden truncate text-xs font-medium sm:block">{{ $b['nama'] }}</span>@endif
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="min-w-0 card">
            <div class="card-body pb-2"><h2 class="card-title">Komposisi ransum</h2></div>
            <div class="overflow-x-auto">
                <table class="table-std">
                    <thead><tr><th>Bahan</th><th class="num">% {{ $e['basis'] }}</th><th class="num">% AF</th><th class="num">% BK</th><th class="num">kg</th><th class="num">Rp/kg</th><th class="num">Biaya</th></tr></thead>
                    <tbody>
                    @foreach ($e['bahan'] as $b) @continue($b['persen'] <= 0)
                        <tr><td class="min-w-[13rem]"><div class="flex items-center gap-2.5"><x-tile :v="$vis[$b['id']] ?? ['bg' => '#9aa3aa', 'fg' => '#fff', 'mono' => '?']" size="h-8 w-8 text-[11px]"/><div><div class="font-semibold">{{ $b['nama'] }}</div><div class="text-xs text-ink-600">{{ $b['kode'] }} · {{ $b['kategori'] }}</div></div></div></td><td class="num font-semibold">{{ $A::f($b['persen']) }}</td><td class="num">{{ $A::f($b['persen_af']) }}</td><td class="num">{{ $A::f($b['persen_bk']) }}</td><td class="num">{{ $A::f($b['berat_kg']) }}</td><td class="num">{{ $A::f($b['harga_per_kg'], 2) }}</td><td class="num">{{ $A::f($b['biaya'], 2) }}</td></tr>
                    @endforeach
                    <tr class="bg-paper font-semibold"><td>Total</td><td class="num">{{ $A::f($e['total_persen']) }}</td><td class="num">100</td><td class="num">100</td><td class="num">{{ $A::f($e['jumlah_kg']) }}</td><td></td><td class="num">{{ $A::f($e['biaya']['total'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="min-w-0 card card-body">
            <h2 class="card-title mb-2">Nutrisi vs kebutuhan (% terhadap batas)</h2>
            <div class="h-72"><canvas id="chartNutrisi"></canvas></div>
        </div>
        <div class="min-w-0 card xl:col-span-2">
            <div class="card-body pb-2"><h2 class="card-title">Kandungan nutrisi</h2></div>
            @include('formulasi.partials.tabel-nutrisi', ['eval' => $e])
        </div>
        @if (! empty($h['kendala']))
            <div class="min-w-0 card xl:col-span-2">
                <div class="card-body pb-2"><h2 class="card-title">Analisis kendala LP</h2><p class="muted">Solver: {{ $h['solver'] ?? '-' }} · {{ $h['iterasi'] ?? '-' }} iterasi · {{ $h['model']['variabel'] ?? '-' }} variabel, {{ $h['model']['kendala'] ?? '-' }} kendala</p></div>
                <div class="overflow-x-auto"><table class="table-std">
                    <thead><tr><th>Kendala</th><th>Jenis</th><th class="num">Batas</th><th class="num">Nilai</th><th>Slack/Surplus</th><th class="num">Besar</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($h['kendala'] as $k)<tr><td>{{ $k['kendala'] }}</td><td>{{ $k['jenis'] }}</td><td class="num">{{ $A::f($k['batas']) }}</td><td class="num">{{ $A::f($k['nilai']) }}</td><td>{{ $k['label_selisih'] }}</td><td class="num">{{ $A::f($k['selisih']) }}</td><td>@if ($k['aktif'])<span class="badge-amber">aktif</span>@else<span class="badge-gray">longgar</span>@endif</td></tr>@endforeach</tbody>
                </table></div>
            </div>
        @endif
        @if (! empty($e['peringatan']))
            <div class="min-w-0 card card-body bg-sun-50 ring-sun-300 xl:col-span-2">
                <h2 class="card-title">Peringatan data</h2>
                <ul class="mt-2 list-disc pl-5 text-sm text-ink-800">@foreach ($e['peringatan'] as $p)<li>{{ $p }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="min-w-0 card card-body">
            <h2 class="card-title">Referensi yang digunakan</h2>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($s['referensi'] ?? [] as $r)<li><b>[{{ $r['kode'] }}]</b> {{ $r['sitasi'] }} <x-verif-badge :ok="$r['terverifikasi']"/></li>@endforeach
            </ul>
        </div>
        <div class="min-w-0 card card-body" x-data="{ open: false }">
            <h2 class="card-title">Snapshot data</h2>
            <p class="muted mt-1">Dibekukan pada {{ \Illuminate\Support\Carbon::parse($s['dibuat_pada'])->format('d/m/Y H:i:s') }} · {{ count($s['bahan']) }} bahan · {{ count($s['kebutuhan']) }} kebutuhan · versi {{ $s['versi'] }}</p>
            @if ($f->catatan)<p class="mt-2 text-sm"><b>Catatan:</b> {{ $f->catatan }}</p>@endif
            <button class="link mt-3 text-sm" @click="open=!open" x-text="open ? 'Sembunyikan JSON' : 'Lihat JSON snapshot'"></button>
            <pre x-show="open" x-cloak class="mt-2 max-h-96 overflow-auto rounded-lg bg-ink-900 p-3 text-xs text-leaf-100">{{ json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @if ($f->laporan->count())
                <p class="mt-3 text-xs text-ink-600">Laporan diekspor {{ $f->laporan->count() }}× (terakhir {{ $f->laporan->max('created_at')?->format('d/m/Y H:i') }}).</p>
            @endif
        </div>
    </div>

    @push('scripts')
    <script type="module">
        const rows = @json($chartRows);
        new Chart(document.getElementById('chartNutrisi'), {
            type: 'bar',
            data: { labels: rows.map(n => `${n.kode} ${n.min !== null ? '≥' : '≤'} ${n.min ?? n.max}`),
                    datasets: [{ data: rows.map(n => { const r = n.min ?? n.max; return r ? Math.round(n.nilai / r * 1000) / 10 : 0; }),
                                 backgroundColor: rows.map(n => n.status === 'ok' ? '#22803f' : (n.status === 'lebih' ? '#e0ad14' : '#e11d48')), borderRadius: 4 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { suggestedMin: 0, suggestedMax: 130 } } },
        });
    </script>
    @endpush
</x-app-layout>
