<x-app-layout title="Referensi Ilmiah">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="page-title">Referensi Ilmiah</h1><p class="muted">Sumber data nutrisi bahan dan kebutuhan ternak. Referensi belum terverifikasi tidak dijadikan acuan utama.</p></div>
        @can('kelola data master')<a href="{{ route('referensi.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah Referensi</a>@endcan
    </div>
    <form class="mb-4"><input type="search" name="q" value="{{ request('q') }}" class="input sm:w-80" placeholder="Cari judul / kode / penulis…"></form>
    <div class="card overflow-x-auto">
        <table class="table-std">
            <thead><tr><th>Kode</th><th>Sitasi</th><th>Jenis</th><th class="num">Bahan</th><th>Status</th>@can('kelola data master')<th></th>@endcan</tr></thead>
            <tbody>
            @foreach ($referensi as $r)
                <tr>
                    <td class="font-mono text-xs font-semibold">{{ $r->kode }}</td>
                    <td class="max-w-2xl">{{ $r->penulis }} ({{ $r->tahun ?? 's.a.' }}). <i>{{ $r->judul }}</i>. {{ $r->penerbit }}
                        @if ($r->doi)<a href="https://doi.org/{{ $r->doi }}" class="link" target="_blank" rel="noopener">DOI: {{ $r->doi }}</a>@elseif ($r->url)<a href="{{ $r->url }}" class="link" target="_blank" rel="noopener">{{ $r->url }}</a>@endif
                        @if ($r->catatan)<div class="text-xs text-amber-700 mt-1">{{ $r->catatan }}</div>@endif</td>
                    <td><span class="badge-gray">{{ \App\Models\Referensi::JENIS[$r->jenis] ?? $r->jenis }}</span></td>
                    <td class="num">{{ $r->bahan_count }}</td>
                    <td><x-verif-badge :ok="$r->terverifikasi"/></td>
                    @can('kelola data master')<td class="whitespace-nowrap"><a href="{{ route('referensi.edit', $r) }}" class="link text-sm">Edit</a></td>@endcan
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
