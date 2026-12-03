@php($A = \App\Support\Angka::class)
<div class="overflow-x-auto">
<table class="table-std">
    <thead><tr><th>Nutrisi</th><th class="num">Nilai ({{ $eval['basis'] }})</th><th class="num">As-Fed</th><th class="num">Bahan Kering</th><th class="num">Total batch</th><th class="num">Min</th><th class="num">Maks</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($eval['nutrisi'] as $n)
        <tr>
            <td><b>{{ $n['kode'] }}</b> <span class="text-xs text-stone-500">{{ $n['nama'] }} ({{ $n['satuan'] }})</span>@unless ($n['lengkap'])<span class="text-amber-600" title="Tidak tersedia: {{ implode(', ', $n['tidak_tersedia']) }}"> *</span>@endunless</td>
            <td class="num font-semibold">{{ $A::f($n['nilai']) }}</td>
            <td class="num">{{ $A::f($n['nilai_af']) }}</td>
            <td class="num">{{ $A::f($n['nilai_bk']) }}</td>
            <td class="num text-stone-500">{{ $A::f($n['total']) }} {{ $n['satuan_total'] }}</td>
            <td class="num">{{ $A::f($n['min'], 2) }}</td>
            <td class="num">{{ $A::f($n['max'], 2) }}</td>
            <td>
                @if ($n['status'] === 'ok')<span class="badge-green">✓ terpenuhi</span>
                @elseif ($n['status'] === 'kurang')<span class="badge-red">kurang {{ $A::f(abs($n['selisih'])) }}</span>
                @elseif ($n['status'] === 'lebih')<span class="badge-amber">lebih {{ $A::f(abs($n['selisih'])) }}</span>@endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
