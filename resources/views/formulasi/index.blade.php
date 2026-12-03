<x-app-layout title="Riwayat Formulasi">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="page-title">Riwayat <span class="page-title-accent">formulasi</span></h1><p class="muted mt-2">Setiap formulasi tersimpan bersama snapshot data sehingga dapat direproduksi.</p></div>
        @can('jalankan simulasi')<a href="{{ route('formulasi.workspace') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Formulasi Baru</a>@endcan
    </div>
    <form class="card card-body mb-4 grid gap-2 sm:flex sm:flex-wrap">
        <input type="search" name="q" value="{{ request('q') }}" class="input sm:w-64" placeholder="Cari nama formulasi…">
        <select name="metode" class="input sm:w-48"><option value="">Semua metode</option>@foreach (\App\Models\Formulasi::METODE as $k => $v)<option value="{{ $k }}" @selected(request('metode') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="ternak" class="input sm:w-56"><option value="">Semua ternak</option>@foreach ($ternak as $t)<option value="{{ $t->id }}" @selected(request('ternak') == $t->id)>{{ $t->nama }}</option>@endforeach</select>
        <button class="btn-secondary">Filter</button>
    </form>
    <form method="GET" action="{{ route('perbandingan.bandingkan') }}" x-data="{ n: 0 }">
        <div class="card overflow-x-auto">
            <table class="table-std table-cards">
                <thead><tr><th class="w-8"></th><th>Formulasi</th><th>Ternak / Fase</th><th>Metode</th><th>Status</th><th class="num">Biaya/kg AF</th><th class="num">Biaya/kg BK</th><th>Penyusun</th><th>Tanggal</th></tr></thead>
                <tbody>
                @forelse ($formulasi as $f)
                    <tr>
                        <td class="cell-check"><input type="checkbox" name="ids[]" value="{{ $f->id }}" class="h-5 w-5" @change="n += $event.target.checked ? 1 : -1"></td>
                        <td class="cell-main min-w-[12rem]"><a href="{{ route('formulasi.show', $f) }}" class="font-semibold hover:underline">{{ $f->nama }}</a><div class="font-mono text-xs text-ink-600">FF-{{ str_pad($f->id, 4, '0', STR_PAD_LEFT) }}</div></td>
                        <td data-label="Ternak"><span>{{ $f->snapshot_data['ternak']['nama'] ?? '-' }}<div class="text-xs text-ink-600">{{ $f->snapshot_data['fase']['nama_fase'] ?? '' }}</div></span></td>
                        <td data-label="Metode"><x-metode-badge :metode="$f->metode"/></td>
                        <td data-label="Status"><x-status-badge :status="$f->status"/></td>
                        <td class="num" data-label="Biaya/kg AF">{{ \App\Support\Angka::rp($f->biaya_per_kg) }}</td>
                        <td class="num" data-label="Biaya/kg BK">{{ \App\Support\Angka::rp($f->biaya_per_kg_bk) }}</td>
                        <td class="text-xs" data-label="Penyusun">{{ $f->user?->name }}</td>
                        <td class="text-xs whitespace-nowrap" data-label="Tanggal">{{ $f->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-ink-600">Belum ada formulasi tersimpan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <button class="btn-secondary" :disabled="n < 2"><x-icon name="compare" class="w-4 h-4"/> Bandingkan terpilih (<span x-text="n"></span>)</button>
            {{ $formulasi->links() }}
        </div>
    </form>
</x-app-layout>
