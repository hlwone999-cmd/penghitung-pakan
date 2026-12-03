@php
$A = \App\Support\Angka::class;
$base = $items->first();
$eb = fn ($f) => $f->hasil_data['evaluasi'];
$persen = fn ($f, $kode) => collect($eb($f)['bahan'])->firstWhere('kode', $kode)['persen'] ?? 0;
$nut = fn ($f, $kode) => collect($eb($f)['nutrisi'])->firstWhere('kode', $kode);
$diff = function ($v, $b, $d = 2, $inverse = false) use ($A) {
    if ($v === null || $b === null) return '';
    $x = round($v - $b, 4);
    if (abs($x) < 1e-4) return '';
    $cls = (($x > 0) !== $inverse) ? 'text-rose-600' : 'text-emerald-700';
    return '<div class="text-xs '.$cls.'">'.($x > 0 ? '+' : '').$A::f($x, $d).'</div>';
};
$chart = [
    'labels' => collect($nutrisi)->keys()->filter(fn ($k) => $items->contains(fn ($f) => ($n = $nut($f, $k)) && ($n['min'] !== null || $n['max'] !== null)))->values(),
];
$chart['datasets'] = $items->map(fn ($f) => ['label' => '#'.$f->id.' '.$f->nama, 'data' => $chart['labels']->map(function ($k) use ($nut, $f) { $n = $nut($f, $k); $r = $n['min'] ?? $n['max'] ?? null; return $n && $r ? round($n['nilai'] / $r * 100, 1) : null; })])->values();
$chart['biaya'] = $items->map(fn ($f) => ['label' => '#'.$f->id, 'v' => $eb($f)['biaya']['per_kg_af']])->values();
@endphp
<x-app-layout title="Perbandingan">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="page-title">{{ $grup?->nama ?? 'Perbandingan Formulasi' }}</h1><p class="muted">Kolom pertama menjadi acuan selisih. Merah = lebih mahal / nilai lebih tinggi.</p>@if ($grup?->catatan)<p class="mt-1 text-sm">{{ $grup->catatan }}</p>@endif</div>
        @if (! $grup)
            <form method="POST" action="{{ route('perbandingan.store') }}" class="flex flex-wrap gap-2">@csrf
                @foreach ($items as $f)<input type="hidden" name="ids[]" value="{{ $f->id }}">@endforeach
                <input name="nama" class="input w-60" placeholder="Nama grup perbandingan" required>
                <button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan grup</button>
            </form>
        @else
            <form method="POST" action="{{ route('perbandingan.destroy', $grup) }}" onsubmit="return confirm('Hapus grup?')">@csrf @method('DELETE')<button class="btn-danger btn-sm"><x-icon name="trash" class="w-4 h-4"/> Hapus grup</button></form>
        @endif
    </div>
    @if ($campuranTernak)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Formulasi yang dibandingkan berasal dari ternak/fase berbeda — kebutuhan nutrisinya tidak sama, tafsirkan dengan hati-hati.</div>
    @endif
    <div class="card overflow-x-auto mb-6">
        <table class="table-std">
            <thead><tr><th>Parameter</th>@foreach ($items as $f)<th class="num"><a href="{{ route('formulasi.show', $f) }}" class="link normal-case">#{{ $f->id }} {{ \Illuminate\Support\Str::limit($f->nama, 28) }}</a></th>@endforeach</tr></thead>
            <tbody>
            <tr><td>Metode</td>@foreach ($items as $f)<td class="num"><x-metode-badge :metode="$f->metode"/></td>@endforeach</tr>
            <tr><td>Status</td>@foreach ($items as $f)<td class="num"><x-status-badge :status="$f->status"/></td>@endforeach</tr>
            <tr><td>Ternak / fase</td>@foreach ($items as $f)<td class="num text-xs">{{ $f->snapshot_data['ternak']['nama'] }}<br>{{ $f->snapshot_data['fase']['nama_fase'] }}</td>@endforeach</tr>
            <tr class="bg-emerald-50/50 font-semibold"><td>Biaya / kg AF</td>@foreach ($items as $f)<td class="num">{{ $A::rp($eb($f)['biaya']['per_kg_af']) }}{!! $loop->first ? '' : $diff($eb($f)['biaya']['per_kg_af'], $eb($base)['biaya']['per_kg_af']) !!}</td>@endforeach</tr>
            <tr><td>Biaya / kg BK</td>@foreach ($items as $f)<td class="num">{{ $A::rp($eb($f)['biaya']['per_kg_bk']) }}{!! $loop->first ? '' : $diff($eb($f)['biaya']['per_kg_bk'], $eb($base)['biaya']['per_kg_bk']) !!}</td>@endforeach</tr>
            <tr><td>BK ransum (%)</td>@foreach ($items as $f)<td class="num">{{ $A::f($eb($f)['bk_ransum']) }}</td>@endforeach</tr>
            <tr><td colspan="99" class="bg-stone-100 text-xs font-semibold uppercase text-stone-500">Komposisi (% basis kebutuhan)</td></tr>
            @foreach ($bahan as $kode => $nama)
                <tr><td>{{ $nama }}</td>@foreach ($items as $f)<td class="num">{{ $A::f($persen($f, $kode)) }}{!! $loop->first ? '' : $diff($persen($f, $kode), $persen($base, $kode)) !!}</td>@endforeach</tr>
            @endforeach
            <tr><td colspan="99" class="bg-stone-100 text-xs font-semibold uppercase text-stone-500">Nutrisi</td></tr>
            @foreach ($nutrisi as $kode => $n)
                <tr><td><b>{{ $kode }}</b> <span class="text-xs text-stone-500">{{ $n['satuan'] }}</span></td>
                    @foreach ($items as $f)
                        @php($v = $nut($f, $kode))
                        <td class="num {{ ($v['status'] ?? null) === 'kurang' ? 'text-rose-600 font-semibold' : (($v['status'] ?? null) === 'lebih' ? 'text-amber-600 font-semibold' : '') }}">{{ $A::f($v['nilai'] ?? null) }}
                            @if ($v && ($v['min'] !== null || $v['max'] !== null))<div class="text-[11px] text-stone-400">{{ $v['min'] !== null ? '≥'.$A::f($v['min'], 2) : '' }} {{ $v['max'] !== null ? '≤'.$A::f($v['max'], 2) : '' }}</div>@endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body lg:col-span-2"><h2 class="card-title mb-2">Pemenuhan kebutuhan (% terhadap batas)</h2><div class="h-80"><canvas id="cmpNutrisi"></canvas></div></div>
        <div class="card card-body"><h2 class="card-title mb-2">Biaya per kg as-fed</h2><div class="h-80"><canvas id="cmpBiaya"></canvas></div></div>
    </div>
    @push('scripts')
    <script type="module">
        const c = @json($chart);
        const pal = ['#047857', '#7c3aed', '#d97706', '#0284c7', '#e11d48', '#57534e'];
        new Chart(document.getElementById('cmpNutrisi'), { type: 'bar', data: { labels: c.labels, datasets: c.datasets.map((d, i) => ({ ...d, backgroundColor: pal[i % 6], borderRadius: 3 })) }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } } });
        new Chart(document.getElementById('cmpBiaya'), { type: 'bar', data: { labels: c.biaya.map(b => b.label), datasets: [{ data: c.biaya.map(b => b.v), backgroundColor: c.biaya.map((_, i) => pal[i % 6]), borderRadius: 4 }] }, options: { maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    </script>
    @endpush
</x-app-layout>
