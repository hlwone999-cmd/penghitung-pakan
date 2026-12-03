<x-app-layout title="Kebutuhan Nutrisi">
    <div class="mb-6"><a href="{{ route('ternak.show', $fase->ternak) }}" class="link text-sm">← {{ $fase->ternak->nama }}</a>
        <h1 class="page-title mt-1">Kebutuhan Nutrisi — {{ $fase->nama_fase }}</h1>
        <p class="muted">Basis <b>{{ $fase->ternak->basis_kebutuhan }}</b>. Kosongkan min &amp; maks bila nutrisi tidak dibatasi. Setiap kebutuhan wajib memiliki referensi agar tidak terjadi generalisasi lintas spesies tanpa dasar.</p></div>
    <form method="POST" action="{{ route('kebutuhan.update', $fase) }}" class="card">
        @csrf @method('PUT')
        <div class="overflow-x-auto">
            <table class="table-std">
                <thead><tr><th>Nutrisi</th><th class="num">Minimum</th><th class="num">Maksimum</th><th>Referensi *</th>@can('verifikasi data')<th>Terverifikasi</th>@endcan</tr></thead>
                <tbody>
                @foreach ($nutrisi as $n)
                    @php($k = $kebutuhan->get($n->id))
                    <tr>
                        <td><b>{{ $n->kode }}</b> <span class="text-xs text-stone-500">{{ $n->nama }} ({{ $n->satuan }})</span></td>
                        <td class="num"><input type="number" step="any" min="0" name="kebutuhan[{{ $n->id }}][min]" value="{{ old("kebutuhan.{$n->id}.min", $k?->min_nilai) }}" class="input-sm w-28 text-right"></td>
                        <td class="num"><input type="number" step="any" min="0" name="kebutuhan[{{ $n->id }}][max]" value="{{ old("kebutuhan.{$n->id}.max", $k?->max_nilai) }}" class="input-sm w-28 text-right"></td>
                        <td><select name="kebutuhan[{{ $n->id }}][referensi_id]" class="input-sm w-48"><option value="">—</option>@foreach ($referensi as $r)<option value="{{ $r->id }}" @selected(old("kebutuhan.{$n->id}.referensi_id", $k?->referensi_id) == $r->id)>{{ $r->kode }}</option>@endforeach</select></td>
                        @can('verifikasi data')<td class="text-center"><input type="hidden" name="kebutuhan[{{ $n->id }}][terverifikasi]" value="0"><input type="checkbox" name="kebutuhan[{{ $n->id }}][terverifikasi]" value="1" class="rounded text-emerald-700" @checked(old("kebutuhan.{$n->id}.terverifikasi", $k?->terverifikasi))></td>@endcan
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body flex justify-end"><button class="btn-primary"><x-icon name="save" class="w-4 h-4"/> Simpan kebutuhan</button></div>
    </form>
</x-app-layout>
