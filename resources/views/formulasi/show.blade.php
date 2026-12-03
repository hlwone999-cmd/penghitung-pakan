@php
$A = \App\Support\Angka::class;
$s = $f->snapshot_data;
$h = $f->hasil_data;
$e = $h['evaluasi'];
$chartRows = collect($e['nutrisi'])->filter(fn ($n) => $n['min'] !== null || $n['max'] !== null)->values();
@endphp
<x-app-layout :title="$f->nama">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2"><x-metode-badge :metode="$f->metode"/><x-status-badge :status="$f->status"/><span class="badge-gray">basis {{ $f->basis }}</span></div>
            <h1 class="page-title mt-2">{{ $f->nama }}</h1>
            <p class="muted">{{ $s['ternak']['nama'] }} · {{ $s['fase']['nama_fase'] }} · disusun {{ $f->user?->name }} · {{ $f->created_at->format('d/m/Y H:i:s') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('formulasi.ulang', $f) }}">@csrf<button class="btn-secondary" title="Hitung ulang dari snapshot tersimpan"><x-icon name="refresh" class="w-4 h-4"/> Ulangi dari snapshot</button></form>
            @can('jalankan simulasi')<a class="btn-secondary" href="{{ route('formulasi.workspace', ['dari' => $f->id]) }}"><x-icon name="edit" class="w-4 h-4"/> Buka di workspace</a>@endcan
            @can('export', $f)
                <a class="btn-primary" href="{{ route('laporan.pdf', $f) }}"><x-icon name="download" class="w-4 h-4"/> PDF</a>
                <a class="btn-primary" href="{{ route('laporan.excel', $f) }}"><x-icon name="download" class="w-4 h-4"/> Excel</a>
            @endcan
            @can('delete', $f)
                <form method="POST" action="{{ route('formulasi.destroy', $f) }}" onsubmit="return confirm('Hapus formulasi ini?')">@csrf @method('DELETE')<button class="btn-danger"><x-icon name="trash" class="w-4 h-4"/></button></form>
            @endcan
        </div>
    </div>

    @if ($ulang)
        <div class="mb-6 rounded-lg border px-4 py-3 text-sm {{ $ulang['identik'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
            <b>Hasil reproduksi ({{ $ulang['solver'] }}):</b> status {{ $ulang['status'] }}, biaya {{ $A::rp($ulang['biaya'], 4) }}/kg AF, selisih komposisi maksimum {{ $A::f($ulang['selisih_maks']) }}%.
            {{ $ulang['identik'] ? '✓ Identik dengan hasil tersimpan.' : 'Hasil berbeda — periksa versi solver.' }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="card card-body"><div class="muted">Biaya / kg as-fed</div><div class="text-2xl font-bold tabular">{{ $A::rp($e['biaya']['per_kg_af']) }}</div></div>
        <div class="card card-body"><div class="muted">Biaya / kg BK</div><div class="text-2xl font-bold tabular">{{ $A::rp($e['biaya']['per_kg_bk']) }}</div></div>
        <div class="card card-body"><div class="muted">Total biaya ({{ $A::f($e['jumlah_kg'], 2) }} kg)</div><div class="text-2xl font-bold tabular">{{ $A::rp($e['biaya']['total']) }}</div></div>
        <div class="card card-body"><div class="muted">BK ransum</div><div class="text-2xl font-bold tabular">{{ $A::f($e['bk_ransum']) }} %</div></div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-body pb-2"><h2 class="card-title">Komposisi ransum</h2></div>
            <div class="overflow-x-auto">
                <table class="table-std">
                    <thead><tr><th>Bahan</th><th class="num">% {{ $e['basis'] }}</th><th class="num">% AF</th><th class="num">% BK</th><th class="num">kg</th><th class="num">Rp/kg</th><th class="num">Biaya</th></tr></thead>
                    <tbody>
                    @foreach ($e['bahan'] as $b) @continue($b['persen'] <= 0)
                        <tr><td>{{ $b['nama'] }}<div class="text-xs text-stone-500">{{ $b['kode'] }} · {{ $b['kategori'] }}</div></td><td class="num font-semibold">{{ $A::f($b['persen']) }}</td><td class="num">{{ $A::f($b['persen_af']) }}</td><td class="num">{{ $A::f($b['persen_bk']) }}</td><td class="num">{{ $A::f($b['berat_kg']) }}</td><td class="num">{{ $A::f($b['harga_per_kg'], 2) }}</td><td class="num">{{ $A::f($b['biaya'], 2) }}</td></tr>
                    @endforeach
                    <tr class="bg-stone-50 font-semibold"><td>Total</td><td class="num">{{ $A::f($e['total_persen']) }}</td><td class="num">100</td><td class="num">100</td><td class="num">{{ $A::f($e['jumlah_kg']) }}</td><td></td><td class="num">{{ $A::f($e['biaya']['total'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card card-body">
            <h2 class="card-title mb-2">Nutrisi vs kebutuhan (% terhadap batas)</h2>
            <div class="h-72"><canvas id="chartNutrisi"></canvas></div>
        </div>
        <div class="card xl:col-span-2">
            <div class="card-body pb-2"><h2 class="card-title">Kandungan nutrisi</h2></div>
            @include('formulasi.partials.tabel-nutrisi', ['eval' => $e])
        </div>
        @if (! empty($h['kendala']))
            <div class="card xl:col-span-2">
                <div class="card-body pb-2"><h2 class="card-title">Analisis kendala LP</h2><p class="muted">Solver: {{ $h['solver'] ?? '-' }} · {{ $h['iterasi'] ?? '-' }} iterasi · {{ $h['model']['variabel'] ?? '-' }} variabel, {{ $h['model']['kendala'] ?? '-' }} kendala</p></div>
                <div class="overflow-x-auto"><table class="table-std">
                    <thead><tr><th>Kendala</th><th>Jenis</th><th class="num">Batas</th><th class="num">Nilai</th><th>Slack/Surplus</th><th class="num">Besar</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($h['kendala'] as $k)<tr><td>{{ $k['kendala'] }}</td><td>{{ $k['jenis'] }}</td><td class="num">{{ $A::f($k['batas']) }}</td><td class="num">{{ $A::f($k['nilai']) }}</td><td>{{ $k['label_selisih'] }}</td><td class="num">{{ $A::f($k['selisih']) }}</td><td>@if ($k['aktif'])<span class="badge-amber">aktif</span>@else<span class="badge-gray">longgar</span>@endif</td></tr>@endforeach</tbody>
                </table></div>
            </div>
        @endif
        @if (! empty($e['peringatan']))
            <div class="card card-body border-amber-200 bg-amber-50/60 xl:col-span-2">
                <h2 class="card-title text-amber-800">Peringatan data</h2>
                <ul class="mt-2 list-disc pl-5 text-sm text-amber-900">@foreach ($e['peringatan'] as $p)<li>{{ $p }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="card card-body">
            <h2 class="card-title">Referensi yang digunakan</h2>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($s['referensi'] ?? [] as $r)<li><b>[{{ $r['kode'] }}]</b> {{ $r['sitasi'] }} <x-verif-badge :ok="$r['terverifikasi']"/></li>@endforeach
            </ul>
        </div>
        <div class="card card-body" x-data="{ open: false }">
            <h2 class="card-title">Snapshot data</h2>
            <p class="muted mt-1">Dibekukan pada {{ \Illuminate\Support\Carbon::parse($s['dibuat_pada'])->format('d/m/Y H:i:s') }} · {{ count($s['bahan']) }} bahan · {{ count($s['kebutuhan']) }} kebutuhan · versi {{ $s['versi'] }}</p>
            @if ($f->catatan)<p class="mt-2 text-sm"><b>Catatan:</b> {{ $f->catatan }}</p>@endif
            <button class="link mt-3 text-sm" @click="open=!open" x-text="open ? 'Sembunyikan JSON' : 'Lihat JSON snapshot'"></button>
            <pre x-show="open" x-cloak class="mt-2 max-h-96 overflow-auto rounded-lg bg-stone-900 p-3 text-xs text-emerald-100">{{ json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @if ($f->laporan->count())
                <p class="mt-3 text-xs text-stone-500">Laporan diekspor {{ $f->laporan->count() }}× (terakhir {{ $f->laporan->max('created_at')?->format('d/m/Y H:i') }}).</p>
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
                                 backgroundColor: rows.map(n => n.status === 'ok' ? '#047857' : (n.status === 'lebih' ? '#d97706' : '#e11d48')), borderRadius: 4 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { suggestedMin: 0, suggestedMax: 130 } } },
        });
    </script>
    @endpush
</x-app-layout>
