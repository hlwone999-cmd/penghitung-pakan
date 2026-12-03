@php($V = \App\Support\Visual::class)
<x-app-layout title="Ternak">
    <div class="mb-5 flex items-end justify-between gap-3">
        <div class="min-w-0"><h1 class="page-title">Ternak &amp; <span class="page-title-accent">kebutuhan</span></h1><p class="muted mt-2">Jenis ternak, fase produksi, dan batas kebutuhan nutrisi minimum/maksimum per fase.</p></div>
        @can('kelola data master')<a href="{{ route('ternak.create') }}" class="btn-primary shrink-0 max-sm:h-12 max-sm:w-12 max-sm:rounded-2xl max-sm:p-0" aria-label="Tambah ternak"><x-icon name="plus" class="h-5 w-5 sm:h-4 sm:w-4"/> <span class="hidden sm:inline">Tambah Ternak</span></a>@endcan
    </div>
    <div class="grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($ternak as $t)
            @php($rum = $t->jenis_ternak === 'ruminansia')
            <a href="{{ route('ternak.show', $t) }}" class="card group flex min-w-0 flex-col p-4 transition hover:-translate-y-0.5 hover:ring-ink-900 active:scale-[0.99] sm:p-5">
                <div class="flex items-start gap-3">
                    <span class="tile h-12 w-12 rounded-xl {{ $rum ? 'bg-leaf-600 text-white' : 'bg-sun-400 text-ink-900' }}">{{ $V::monogram($t->nama) }}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="card-title leading-none">{{ $t->nama }}</h2>
                        <p class="mt-1 truncate text-xs text-ink-600"><span class="font-mono">{{ $t->kode }}</span> · {{ $t->jenisLabel() }} · basis {{ $t->basis_kebutuhan }}</p>
                    </div>
                    <x-icon name="chevron-right" class="mt-1 h-5 w-5 shrink-0 text-ink-300 transition group-hover:translate-x-0.5 group-hover:text-ink-900"/>
                </div>
                @if ($t->deskripsi)<p class="mt-3 line-clamp-2 text-sm text-ink-600">{{ $t->deskripsi }}</p>@endif
                <ul class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($t->fase as $f)
                        <li class="inline-flex max-w-full items-center gap-1.5 rounded-lg bg-paper px-2.5 py-1 text-xs font-medium text-ink-800">
                            <span class="min-w-0 break-words">{{ $f->nama_fase }}</span>
                            <span class="shrink-0 rounded bg-ink-900 px-1.5 font-mono text-[10px] font-bold text-sun-400">{{ $f->kebutuhan_count }}</span>
                        </li>
                    @endforeach
                </ul>
            </a>
        @endforeach
    </div>
</x-app-layout>
