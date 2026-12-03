@php($A = \App\Support\Angka::class)
@php($bk = $bahan->nilai('BK'))
<x-app-layout :title="$bahan->nama">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('bahan.index') }}" class="link text-sm">← Database bahan</a>
            <h1 class="page-title mt-1">{{ $bahan->nama }}</h1>
            <p class="muted">{{ $bahan->kode }} · {{ $bahan->kategori?->nama }} @if ($bahan->nama_latin)· <i>{{ $bahan->nama_latin }}</i>@endif</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('verifikasi data')
                <form method="POST" action="{{ route('bahan.verifikasi', $bahan) }}">@csrf
                    <input type="hidden" name="terverifikasi" value="{{ $bahan->punyaDataBelumTerverifikasi() ? 1 : 0 }}">
                    <button class="btn-secondary"><x-icon name="check" class="w-4 h-4"/> {{ $bahan->punyaDataBelumTerverifikasi() ? 'Tandai semua terverifikasi' : 'Cabut verifikasi' }}</button>
                </form>
            @endcan
            @can('kelola data master')
                <a href="{{ route('bahan.edit', $bahan) }}" class="btn-primary"><x-icon name="edit" class="w-4 h-4"/> Edit</a>
                <form method="POST" action="{{ route('bahan.destroy', $bahan) }}" onsubmit="return confirm('Hapus bahan ini? Formulasi lama tidak terpengaruh (snapshot).')">@csrf @method('DELETE')<button class="btn-danger"><x-icon name="trash" class="w-4 h-4"/></button></form>
            @endcan
        </div>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body space-y-3 text-sm">
            <h2 class="card-title">Informasi</h2>
            <dl class="grid grid-cols-2 gap-y-2">
                <dt class="text-stone-500">Basis data</dt><dd>{{ \App\Models\BahanPakan::BASIS[$bahan->basis] }}</dd>
                <dt class="text-stone-500">Harga</dt><dd>{{ $A::rp($bahan->harga_per_kg) }}/kg as-fed</dd>
                @if ($bk)<dt class="text-stone-500">Harga per kg BK</dt><dd>{{ $A::rp($bahan->harga_per_kg / ($bk / 100)) }}</dd>@endif
                <dt class="text-stone-500">Batas penggunaan</dt><dd>{{ $A::f($bahan->batas_min_default, 2) }} – {{ $A::f($bahan->batas_maks_default, 2) }} %</dd>
                <dt class="text-stone-500">Satuan</dt><dd>{{ $bahan->satuan_default }}</dd>
                <dt class="text-stone-500">Sumber utama</dt><dd>{{ $bahan->referensi?->kode ?? $bahan->sumber }} {{ $bahan->tahun ? '('.$bahan->tahun.')' : '' }}</dd>
            </dl>
            @if ($bahan->referensi)<p class="text-xs text-stone-500">{{ $bahan->referensi->sitasi() }}</p>@endif
            @if ($bahan->deskripsi)<p class="rounded-lg bg-stone-50 p-3">{{ $bahan->deskripsi }}</p>@endif
        </div>
        <div class="card lg:col-span-2">
            <div class="card-body pb-2"><h2 class="card-title">Kandungan nutrisi</h2><p class="muted">Kolom konversi dihitung dari BK {{ $bk ? $A::f($bk, 2).'%' : '(tidak ada)' }}.</p></div>
            <div class="overflow-x-auto">
                <table class="table-std">
                    <thead><tr><th>Nutrisi</th><th class="num">Nilai tercatat ({{ $bahan->basis }})</th><th class="num">As-Fed</th><th class="num">Bahan Kering</th><th>Sumber</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($nutrisi as $n)
                        @php($k = $bahan->komposisi->firstWhere('nutrisi_id', $n->id))
                        @php($v = $k?->nilai)
                        @php($af = $v === null ? null : ($n->kode === 'BK' ? $v : ($bahan->basis === 'AF' ? $v : ($bk ? $v * $bk / 100 : null))))
                        @php($dm = $v === null ? null : ($n->kode === 'BK' ? 100 : ($bahan->basis === 'DM' ? $v : ($bk ? $v / ($bk / 100) : null))))
                        <tr class="{{ $v === null ? 'text-stone-400' : '' }}">
                            <td><b>{{ $n->kode }}</b> <span class="text-xs">{{ $n->nama }} ({{ $n->satuan }})</span></td>
                            <td class="num font-semibold">{{ $A::f($v) }}</td><td class="num">{{ $A::f($af) }}</td><td class="num">{{ $A::f($dm) }}</td>
                            <td class="text-xs">{{ $k?->referensi?->kode ?? $k?->sumber_ref ?? '—' }}</td>
                            <td>@if ($k)<x-verif-badge :ok="$k->terverifikasi"/>@else<span class="text-xs">tidak tersedia</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
