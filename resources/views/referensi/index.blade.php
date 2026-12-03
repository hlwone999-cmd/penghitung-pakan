<x-app-layout title="Referensi Ilmiah">
    <div class="mb-5 flex items-end justify-between gap-3">
        <div class="min-w-0"><h1 class="page-title">Referensi <span class="page-title-accent">ilmiah</span></h1><p class="muted mt-2">Sumber data nutrisi bahan dan kebutuhan ternak. Referensi belum terverifikasi tidak dijadikan acuan utama.</p></div>
        @can('kelola data master')<a href="{{ route('referensi.create') }}" class="btn-primary shrink-0 max-sm:h-12 max-sm:w-12 max-sm:rounded-2xl max-sm:p-0" aria-label="Tambah referensi"><x-icon name="plus" class="h-5 w-5 sm:h-4 sm:w-4"/> <span class="hidden sm:inline">Tambah Referensi</span></a>@endcan
    </div>
    <form class="mb-4"><input type="search" name="q" value="{{ request('q') }}" class="input bg-white sm:w-80" placeholder="Cari judul / kode / penulis…"></form>
    <div class="card overflow-x-auto">
        <table class="table-std table-cards">
            <thead><tr><th>Kode</th><th>Sitasi</th><th>Jenis</th><th class="num">Bahan</th><th>Status</th>@can('kelola data master')<th></th>@endcan</tr></thead>
            <tbody>
            @foreach ($referensi as $r)
                <tr>
                    <td class="cell-main font-mono text-xs font-semibold">{{ $r->kode }}</td>
                    <td class="cell-block max-w-2xl">{{ $r->penulis }} ({{ $r->tahun ?? 's.a.' }}). <i>{{ $r->judul }}</i>. {{ $r->penerbit }}
                        @if ($r->doi)<a href="https://doi.org/{{ $r->doi }}" class="link" target="_blank" rel="noopener">DOI: {{ $r->doi }}</a>@elseif ($r->url)<a href="{{ $r->url }}" class="link" target="_blank" rel="noopener">{{ $r->url }}</a>@endif
                        @if ($r->catatan)<div class="text-xs text-sun-600 mt-1">{{ $r->catatan }}</div>@endif</td>
                    <td data-label="Jenis"><span class="badge-gray">{{ \App\Models\Referensi::JENIS[$r->jenis] ?? $r->jenis }}</span></td>
                    <td class="num" data-label="Bahan">{{ $r->bahan_count }}</td>
                    <td data-label="Status"><x-verif-badge :ok="$r->terverifikasi"/></td>
                    @can('kelola data master')<td class="whitespace-nowrap max-sm:!justify-end max-sm:pt-2"><a href="{{ route('referensi.edit', $r) }}" class="link text-sm">Edit</a></td>@endcan
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
