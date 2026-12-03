<x-app-layout title="Perbandingan Formulasi">
    <div class="mb-6"><h1 class="page-title">Perbandingan <span class="page-title-accent">formulasi</span></h1><p class="muted mt-2">Bandingkan 2–6 formulasi tersimpan secara berdampingan (mis. LP vs Trial, atau antar sesi).</p></div>
    <div class="grid gap-6 xl:grid-cols-3">
        <form method="GET" action="{{ route('perbandingan.bandingkan') }}" class="card xl:col-span-2" x-data="{ n: 0 }">
            <div class="card-body pb-2 flex items-center justify-between"><h2 class="card-title">Pilih formulasi</h2><button class="btn-primary" :disabled="n < 2 || n > 6"><x-icon name="compare" class="w-4 h-4"/> Bandingkan (<span x-text="n"></span>)</button></div>
            <div class="max-h-[600px] overflow-auto">
                <table class="table-std table-cards">
                    <thead class="sticky top-0"><tr><th></th><th>Formulasi</th><th>Ternak / Fase</th><th>Metode</th><th class="num">Rp/kg AF</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($formulasi as $f)
                        <tr><td class="cell-check"><input type="checkbox" name="ids[]" value="{{ $f->id }}" class="h-5 w-5" @change="n += $event.target.checked ? 1 : -1"></td>
                            <td class="cell-main"><a class="link" href="{{ route('formulasi.show', $f) }}">{{ $f->nama }}</a><div class="text-xs text-ink-600">{{ $f->created_at->format('d/m/Y H:i') }} · {{ $f->user?->name }}</div></td>
                            <td class="text-xs" data-label="Ternak"><span>{{ $f->snapshot_data['ternak']['nama'] ?? '' }}<br class="max-sm:hidden"><span class="sm:hidden"> · </span>{{ $f->snapshot_data['fase']['nama_fase'] ?? '' }}</span></td>
                            <td data-label="Metode"><x-metode-badge :metode="$f->metode"/></td><td class="num" data-label="Rp/kg AF">{{ \App\Support\Angka::rp($f->biaya_per_kg) }}</td><td data-label="Status"><x-status-badge :status="$f->status"/></td></tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-ink-600">Belum ada formulasi tersimpan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </form>
        <div class="card card-body">
            <h2 class="card-title">Grup perbandingan tersimpan</h2>
            <ul class="mt-3 divide-y divide-ink-100">
                @forelse ($tersimpan as $p)
                    <li class="flex items-center justify-between py-2 text-sm"><a class="link" href="{{ route('perbandingan.show', $p) }}">{{ $p->nama }}</a><span class="text-xs text-ink-600">{{ count($p->formulasi_ids) }} formulasi</span></li>
                @empty
                    <li class="py-2 text-sm text-ink-600">Belum ada.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
