<x-app-layout title="Ternak">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="page-title">Ternak &amp; Kebutuhan Nutrisi</h1><p class="muted">Jenis ternak, fase produksi, dan batas kebutuhan nutrisi minimum/maksimum per fase.</p></div>
        @can('kelola data master')<a href="{{ route('ternak.create') }}" class="btn-primary"><x-icon name="plus" class="w-4 h-4"/> Tambah Ternak</a>@endcan
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($ternak as $t)
            <a href="{{ route('ternak.show', $t) }}" class="card card-body hover:border-emerald-300 transition">
                <div class="flex items-start justify-between gap-2">
                    <div><h2 class="text-lg font-semibold">{{ $t->nama }}</h2><p class="muted">{{ $t->kode }} · {{ $t->jenisLabel() }}</p></div>
                    <span class="badge-blue">basis {{ $t->basis_kebutuhan }}</span>
                </div>
                @if ($t->deskripsi)<p class="mt-2 text-sm text-stone-600">{{ $t->deskripsi }}</p>@endif
                <ul class="mt-3 flex flex-wrap gap-2">@foreach ($t->fase as $f)<li class="badge-gray">{{ $f->nama_fase }} · {{ $f->kebutuhan_count }} kebutuhan</li>@endforeach</ul>
            </a>
        @endforeach
    </div>
</x-app-layout>
