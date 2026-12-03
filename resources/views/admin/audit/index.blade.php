<x-app-layout title="Audit Log">
    <div class="mb-6"><h1 class="page-title">Audit <span class="page-title-accent">log</span></h1><p class="muted mt-2">Jejak aktivitas pengguna atas data bahan, ternak, kebutuhan, formulasi, pengguna, dan peran.</p></div>
    <form class="card card-body mb-4 flex flex-wrap gap-2">
        <select name="model" class="input sm:w-56"><option value="">Semua objek</option>@foreach ($models as $m)<option @selected(request('model') === $m)>{{ $m }}</option>@endforeach</select>
        <select name="aksi" class="input sm:w-48"><option value="">Semua aksi</option>@foreach ($aksiList as $a)<option @selected(request('aksi') === $a)>{{ $a }}</option>@endforeach</select>
        <input type="search" name="q" value="{{ request('q') }}" class="input sm:w-56" placeholder="Cari label…">
        <button class="btn-secondary">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table-std table-cards">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Perubahan</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="text-xs whitespace-nowrap" data-label="Waktu">{{ $l->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td class="text-xs" data-label="Pengguna">{{ $l->user?->name ?? 'sistem' }}</td>
                    <td data-label="Aksi"><span class="{{ match (true) { str_contains($l->aksi, 'hapus') => 'badge-red', str_contains($l->aksi, 'dibuat') || str_contains($l->aksi, 'buat') => 'badge-green', default => 'badge-blue' } }}">{{ $l->aksi }}</span></td>
                    <td class="cell-main text-xs max-sm:order-first">{{ $l->model_type }} {{ $l->model_id ? '#'.$l->model_id : '' }}<div class="text-ink-600">{{ $l->label }}</div></td>
                    <td class="cell-block text-xs max-w-md" data-label="Perubahan">
                        @if ($l->perubahan)
                            <details><summary class="cursor-pointer text-leaf-700">lihat</summary><pre class="mt-1 max-h-48 overflow-auto rounded bg-paper p-2 text-[11px]">{{ json_encode($l->perubahan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>
                        @endif
                    </td>
                    <td class="text-xs" data-label="IP">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-ink-600">Belum ada aktivitas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</x-app-layout>
