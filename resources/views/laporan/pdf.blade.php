@php
$A = \App\Support\Angka::class;
$s = $f->snapshot_data;
$h = $f->hasil_data;
$e = $h['evaluasi'];
$grafik = collect($e['nutrisi'])->filter(fn ($n) => $n['min'] !== null || $n['max'] !== null)->map(function ($n) {
    $r = $n['min'] ?? $n['max'];
    return $n + ['pct' => $r ? round($n['nilai'] / $r * 100, 1) : 0];
});
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Formulasi {{ $f->nama }}</title>
<style>
    @page { margin: 22mm 16mm 18mm 16mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1c1917; }
    h1 { font-size: 16px; margin: 0; color: #064e3b; }
    h2 { font-size: 11.5px; color: #064e3b; border-bottom: 1.5px solid #065f46; padding-bottom: 3px; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #d1fae5; text-align: left; padding: 4px 5px; font-size: 8.5px; }
    td { padding: 3px 5px; border-bottom: 0.5px solid #e7e5e4; }
    .r { text-align: right; }
    .muted { color: #78716c; }
    .ok { color: #047857; font-weight: bold; } .bad { color: #e11d48; font-weight: bold; } .warn { color: #d97706; font-weight: bold; }
    .kop { border-bottom: 2.5px double #065f46; padding-bottom: 6px; margin-bottom: 10px; }
    .grid td { border: none; padding: 2px 4px; }
    .bar-bg { background: #f5f5f4; height: 9px; width: 100%; }
    .bar { height: 9px; }
    footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5px; color: #a8a29e; text-align: center; }
    .box { background: #fafaf9; border: 0.5px solid #e7e5e4; padding: 6px; }
</style>
</head>
<body>
<footer>FeedFormulation · Kelompok 7 Praktikum Manajemen Nutrisi Presisi UB · dicetak {{ now()->format('d/m/Y H:i:s') }} · Formulasi #{{ $f->id }}</footer>

<div class="kop">
    <table class="grid"><tr>
        <td><h1>LAPORAN FORMULASI RANSUM</h1><div class="muted">FeedFormulation — Praktikum Manajemen Nutrisi Presisi, Fakultas Peternakan Universitas Brawijaya</div></td>
        <td class="r muted">Cap waktu cetak:<br><b>{{ now()->format('d-m-Y H:i:s T') }}</b></td>
    </tr></table>
</div>

<table class="grid">
    <tr><td width="22%">Nama formulasi</td><td>: <b>{{ $f->nama }}</b></td><td width="20%">Metode</td><td>: {{ $f->metodeLabel() }}</td></tr>
    <tr><td>Ternak</td><td>: {{ $s['ternak']['nama'] }}</td><td>Status solusi</td><td>: <b class="{{ $f->statusBaik() ? 'ok' : 'bad' }}">{{ $f->statusLabel() }}</b></td></tr>
    <tr><td>Fase produksi</td><td>: {{ $s['fase']['nama_fase'] }}</td><td>Solver</td><td>: {{ $h['solver'] ?? 'Kalkulator nutrisi' }}</td></tr>
    <tr><td>Basis kebutuhan</td><td>: {{ $s['basis'] === 'DM' ? 'Bahan kering (DM)' : 'As-fed (AF)' }}</td><td>Penyusun</td><td>: {{ $f->user?->name }}</td></tr>
    <tr><td>Tanggal formulasi</td><td>: {{ $f->created_at->format('d-m-Y H:i:s') }}</td><td>Snapshot data</td><td>: {{ \Illuminate\Support\Carbon::parse($s['dibuat_pada'])->format('d-m-Y H:i:s') }}</td></tr>
</table>

<h2>Ringkasan Biaya</h2>
<table>
    <tr><th>Biaya / kg as-fed</th><th>Biaya / kg BK</th><th>Ukuran batch</th><th>Total biaya batch</th><th>BK ransum</th></tr>
    <tr><td>{{ $A::rp($e['biaya']['per_kg_af'], 4) }}</td><td>{{ $A::rp($e['biaya']['per_kg_bk'], 4) }}</td><td>{{ $A::f($e['jumlah_kg']) }} kg</td><td><b>{{ $A::rp($e['biaya']['total'], 2) }}</b></td><td>{{ $A::f($e['bk_ransum']) }} %</td></tr>
</table>

<h2>Komposisi Bahan Pakan</h2>
<table>
    <tr><th>No</th><th>Bahan</th><th>Kategori</th><th class="r">% {{ $e['basis'] }}</th><th class="r">% As-Fed</th><th class="r">% BK</th><th class="r">Berat (kg)</th><th class="r">Harga (Rp/kg)</th><th class="r">Biaya (Rp)</th></tr>
    @php($no = 0)
    @foreach ($e['bahan'] as $b) @continue($b['persen'] <= 0)
        <tr><td>{{ ++$no }}</td><td>{{ $b['nama'] }}</td><td>{{ $b['kategori'] }}</td><td class="r"><b>{{ $A::f($b['persen']) }}</b></td><td class="r">{{ $A::f($b['persen_af']) }}</td><td class="r">{{ $A::f($b['persen_bk']) }}</td><td class="r">{{ $A::f($b['berat_kg']) }}</td><td class="r">{{ $A::f($b['harga_per_kg'], 2) }}</td><td class="r">{{ $A::f($b['biaya'], 2) }}</td></tr>
    @endforeach
    <tr><td></td><td><b>TOTAL</b></td><td></td><td class="r"><b>{{ $A::f($e['total_persen']) }}</b></td><td class="r">100</td><td class="r">100</td><td class="r">{{ $A::f($e['jumlah_kg']) }}</td><td></td><td class="r"><b>{{ $A::f($e['biaya']['total'], 2) }}</b></td></tr>
</table>

<h2>Kandungan Nutrisi Ransum vs Kebutuhan</h2>
<table>
    <tr><th>Nutrisi</th><th>Satuan</th><th class="r">Nilai ({{ $e['basis'] }})</th><th class="r">As-Fed</th><th class="r">BK</th><th class="r">Total batch</th><th class="r">Min</th><th class="r">Maks</th><th>Status</th></tr>
    @foreach ($e['nutrisi'] as $n)
        <tr><td><b>{{ $n['kode'] }}</b> {{ $n['nama'] }}{{ $n['lengkap'] ? '' : ' *' }}</td><td>{{ $n['satuan'] }}</td><td class="r"><b>{{ $A::f($n['nilai']) }}</b></td><td class="r">{{ $A::f($n['nilai_af']) }}</td><td class="r">{{ $A::f($n['nilai_bk']) }}</td><td class="r">{{ $A::f($n['total']) }} {{ $n['satuan_total'] }}</td><td class="r">{{ $A::f($n['min'], 2) }}</td><td class="r">{{ $A::f($n['max'], 2) }}</td>
            <td>@if ($n['status'] === 'ok')<span class="ok">Terpenuhi</span>@elseif ($n['status'] === 'kurang')<span class="bad">Kurang {{ $A::f(abs($n['selisih'])) }}</span>@elseif ($n['status'] === 'lebih')<span class="warn">Lebih {{ $A::f(abs($n['selisih'])) }}</span>@else<span class="muted">—</span>@endif</td></tr>
    @endforeach
</table>
<p class="muted">* sebagian bahan tidak memiliki data nutrisi tersebut (dihitung 0, bukan diisi nol di database).</p>

<h2>Grafik Pemenuhan Kebutuhan (% terhadap batas)</h2>
<table class="grid">
    @foreach ($grafik as $g)
        @php($w = min(max($g['pct'], 0), 150) / 150 * 100)
        <tr><td width="18%">{{ $g['kode'] }} {{ $g['min'] !== null ? '≥' : '≤' }} {{ $A::f($g['min'] ?? $g['max'], 2) }}</td>
            <td><div class="bar-bg"><div class="bar" style="width: {{ $w }}%; background: {{ $g['status'] === 'ok' ? '#047857' : ($g['status'] === 'lebih' ? '#d97706' : '#e11d48') }};"></div></div></td>
            <td width="10%" class="r">{{ $A::f($g['pct'], 1) }}%</td></tr>
    @endforeach
    <tr><td></td><td class="muted">0% &nbsp;—&nbsp; garis 100% berada pada 2/3 lebar batang &nbsp;—&nbsp; 150%</td><td></td></tr>
</table>

@if (! empty($h['kendala']))
<h2>Analisis Kendala Linear Programming (slack / surplus)</h2>
<table>
    <tr><th>Kendala</th><th>Jenis</th><th class="r">Batas</th><th class="r">Nilai</th><th>Slack/Surplus</th><th class="r">Besar</th><th>Binding</th></tr>
    @foreach ($h['kendala'] as $k)
        <tr><td>{{ $k['kendala'] }}</td><td>{{ $k['jenis'] }}</td><td class="r">{{ $A::f($k['batas']) }}</td><td class="r">{{ $A::f($k['nilai']) }}</td><td>{{ $k['label_selisih'] }}</td><td class="r">{{ $A::f($k['selisih']) }}</td><td>{{ $k['aktif'] ? 'Ya' : 'Tidak' }}</td></tr>
    @endforeach
</table>
@endif

@if (! empty($e['peringatan']))
<h2>Catatan &amp; Peringatan Data</h2>
<div class="box"><ul style="margin:0; padding-left: 14px;">@foreach ($e['peringatan'] as $p)<li>{{ $p }}</li>@endforeach</ul></div>
@endif
@if ($f->catatan)<p><b>Catatan penyusun:</b> {{ $f->catatan }}</p>@endif

<h2>Sumber Data Bahan (snapshot)</h2>
<table>
    <tr><th>Bahan</th><th>Basis</th><th>Sumber</th><th class="r">BK</th><th class="r">PK</th><th class="r">EM</th><th class="r">TDN</th><th class="r">SK</th><th class="r">Ca</th><th class="r">P</th></tr>
    @foreach ($s['bahan'] as $b)
        <tr><td>{{ $b['nama'] }}</td><td>{{ $b['basis'] }}</td><td>{{ $b['sumber'] }}</td>
            @foreach (['BK', 'PK', 'EM', 'TDN', 'SK', 'CA', 'P'] as $k)<td class="r">{{ isset($b['nilai'][$k]) ? $A::f($b['nilai'][$k], 2) : 'n/a' }}</td>@endforeach</tr>
    @endforeach
</table>

<h2>Daftar Referensi Ilmiah</h2>
<ol style="padding-left: 14px;">
    @foreach ($s['referensi'] ?? [] as $r)<li style="margin-bottom: 3px;">[{{ $r['kode'] }}] {{ $r['sitasi'] }}{{ $r['terverifikasi'] ? '' : ' (belum terverifikasi)' }}</li>@endforeach
</ol>
</body>
</html>
