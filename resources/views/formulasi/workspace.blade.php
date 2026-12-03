@php
$config = [
    'ternak' => $ternak->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'jenis_ternak' => $t->jenis_ternak, 'basis_kebutuhan' => $t->basis_kebutuhan, 'fase' => $t->fase->map(fn ($f) => ['id' => $f->id, 'nama_fase' => $f->nama_fase])->values()])->values(),
    'kategori' => $kategori,
    'bahan' => $bahan,
    'prefill' => $prefill,
    'jumlahKgDefault' => $jumlahKgDefault,
    'solvers' => $solvers,
    'canSave' => auth()->user()->can('simpan formulasi'),
    'canExport' => auth()->user()->can('lihat riwayat formulasi'),
    'routes' => [
        'kebutuhan' => route('formulasi.kebutuhan', '__ID__'),
        'siapkan' => route('formulasi.siapkan'),
        'optimasi' => route('formulasi.optimasi'),
        'evaluasi' => route('formulasi.evaluasi'),
        'simpan' => route('formulasi.store'),
        'pdf' => route('laporan.pdf', '__ID__'),
        'excel' => route('laporan.excel', '__ID__'),
    ],
];
@endphp
<x-app-layout title="Workspace Formulasi">
<div x-data="workspace({{ Js::from($config) }})" x-cloak>

    {{-- ===================== LANGKAH ===================== --}}
    <div class="no-scrollbar -mx-4 mb-5 flex snap-x gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:mb-6 sm:px-0">
        <template x-for="l in langkah" :key="l.no">
            <button type="button" @click="keLangkah(l.no)"
                    :class="l.done ? 'step-done' : (l.no === langkahKini ? 'step-now' : 'step-todo')">
                <span x-text="l.no + ' · ' + l.label"></span><span x-show="l.done">✓</span>
            </button>
        </template>
    </div>

    {{-- ===================== JUDUL ===================== --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-5">
        <div class="min-w-0">
            <h1 class="page-title text-[2.75rem] sm:text-6xl lg:text-7xl">
                <span class="block" x-text="ternak?.nama ?? 'Formulasi'"></span>
                <span class="page-title-accent block" x-text="(fase?.nama_fase ?? '').replace(/\s*\(P3UB\)$/, '')"></span>
            </h1>
            <p class="mt-3 text-sm text-ink-600">
                <span x-text="'Basis ' + (basis === 'DM' ? 'bahan kering' : 'as-fed')"></span> ·
                <span x-text="kebutuhan.length + ' kebutuhan nutrisi'"></span>
                <template x-if="kebutuhan[0]?.sumber"><span x-text="' · sumber ' + [...new Set(kebutuhan.map((k) => k.sumber))].join(', ')"></span></template>
                <span x-show="loadingSnapshot" class="badge-gray ml-1">memuat data…</span>
            </p>
        </div>
        <div class="seg w-full scroll-mt-24 sm:w-auto" x-ref="metode">
            <button class="tab flex-1" :class="tab==='lp' && 'tab-active'" @click="tab='lp'">Linear <span class="hidden sm:inline">Programming</span><span class="sm:hidden">Prog.</span></button>
            <button class="tab flex-1" :class="tab==='trial' && 'tab-active'" @click="tab='trial'">Trial &amp; Error</button>
            <button class="tab flex-1" :class="tab==='banding' && 'tab-active'" @click="tab='banding'">Banding<span class="hidden sm:inline">kan</span><span class="ml-1 font-mono text-xs opacity-70" x-show="kolomBanding.length" x-text="kolomBanding.length"></span></button>
        </div>
    </div>

    {{-- ===================== PENGATURAN (LANGKAH 1 & 2) ===================== --}}
    <div class="mb-8">
        <button type="button" @click="setupOpen=!setupOpen" class="mb-3 flex w-full items-center justify-between gap-3 text-left">
            <span class="eyebrow">Ternak, kebutuhan &amp; bahan</span>
            <span class="btn-ghost btn-sm"><span x-text="setupOpen ? 'Sembunyikan' : 'Atur'"></span> <x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="setupOpen && 'rotate-180'"/></span>
        </button>
        <div x-show="setupOpen" class="grid min-w-0 gap-5 2xl:grid-cols-12">
            {{-- LANGKAH 1 --}}
            <section class="card min-w-0 scroll-mt-24 2xl:col-span-5" x-ref="langkah1">
                <div class="card-body space-y-4">
                    <h2 class="card-title flex items-center gap-2"><span class="grid h-7 w-7 place-items-center rounded-full bg-ink-900 font-mono text-xs text-sun-400">1</span> Ternak, fase &amp; kebutuhan</h2>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="label">Jenis ternak</label>
                            <select class="input" x-model.number="ternakId" @change="pilihTernak()">
                                <template x-for="t in ternakList" :key="t.id"><option :value="t.id" x-text="t.nama"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="label">Fase produksi</label>
                            <select class="input" x-model.number="faseId" @change="loadKebutuhan()">
                                <template x-for="f in (ternak?.fase || [])" :key="f.id"><option :value="f.id" x-text="f.nama_fase"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="label">Batch (kg as-fed)</label>
                            <input type="number" min="0.001" step="any" class="input font-mono" x-model.number="jumlahKg" @change="changed()">
                        </div>
                    </div>
                    <p class="text-xs text-ink-600" x-show="info?.fase?.konsumsi_bk_kg">
                        Konsumsi BK: <b class="font-mono" x-text="fmt(info?.fase?.konsumsi_bk_kg, 2)"></b> kg/ekor/hari.
                    </p>
                    <div class="max-h-[420px] overflow-auto rounded-xl ring-1 ring-ink-900/10">
                        <table class="table-std">
                            <thead class="sticky top-0 z-10"><tr><th>Nutrisi</th><th class="num">Min</th><th class="num">Maks</th><th>Sumber</th></tr></thead>
                            <tbody>
                            <template x-for="k in kebutuhan" :key="k.nutrisi_id">
                                <tr :class="kebutuhanDiubah(k) && 'bg-sun-100'">
                                    <td><span class="font-semibold" x-text="k.kode"></span> <span class="text-xs text-ink-600" x-text="k.satuan"></span></td>
                                    <td class="num"><input type="number" step="any" min="0" class="input-sm w-24 text-right" x-model.number="k.min" @change="changed()"></td>
                                    <td class="num"><input type="number" step="any" min="0" class="input-sm w-24 text-right" x-model.number="k.max" @change="changed()"></td>
                                    <td class="text-xs">
                                        <span x-text="k.sumber"></span>
                                        <span x-show="!k.terverifikasi" class="badge-amber ml-1" title="Belum terverifikasi">!</span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!kebutuhan.length"><td colspan="4" class="py-4 text-center text-ink-600">Belum ada data kebutuhan untuk fase ini.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-xs text-ink-600">
                        <span>Nilai pada basis <b x-text="basis"></b>. BK dibandingkan sebagai % as-fed. Baris kuning = diubah untuk sesi ini.</span>
                        <button class="link" @click="resetKebutuhan()">Reset</button>
                    </div>
                </div>
            </section>

            {{-- LANGKAH 2 --}}
            <section class="card min-w-0 scroll-mt-24 2xl:col-span-7" x-ref="langkah2">
                <div class="card-body space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="card-title flex items-center gap-2"><span class="grid h-7 w-7 place-items-center rounded-full bg-ink-900 font-mono text-xs text-sun-400">2</span> Bahan pakan <span class="badge-dark" x-text="items.length + ' dipilih'"></span></h2>
                        <div class="flex flex-wrap gap-2">
                            <button class="btn-amber btn-sm" @click="presetBahan()" title="Pilih bahan yang lazim untuk jenis ternak ini"><x-icon name="sparkles" class="h-4 w-4"/> Rekomendasi</button>
                            <button class="btn-ghost btn-sm" @click="pilihSemuaTampil(true)">Pilih tampil</button>
                            <button class="btn-ghost btn-sm" @click="pilihSemuaTampil(false)">Lepas tampil</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <input type="search" class="input col-span-2 sm:col-span-1" placeholder="Cari bahan…" x-model="cari">
                        <select class="input" x-model="filterKategori">
                            <option value="">Semua kategori</option>
                            <template x-for="k in kategoriList" :key="k.id"><option :value="k.kode" x-text="k.nama"></option></template>
                        </select>
                        <select class="input" x-model="filterSumber" title="Filter sumber data">
                            <option value="">Semua sumber</option>
                            <template x-for="s in sumberList" :key="s"><option :value="s" x-text="s"></option></template>
                        </select>
                    </div>
                    {{-- Daftar pilih bahan (HP & tablet kecil) --}}
                    <div class="-mx-1 max-h-[60vh] space-y-1.5 overflow-y-auto overscroll-contain px-1 md:hidden">
                        <template x-for="b in katalogTampil" :key="b.id">
                            <div class="rounded-xl ring-1 transition" :class="isSelected(b.id) ? 'bg-leaf-50 ring-leaf-600/40' : 'bg-white ring-ink-900/10'">
                                <label class="flex cursor-pointer items-center gap-3 p-2.5">
                                    <input type="checkbox" class="h-5 w-5 shrink-0 rounded-md" :checked="isSelected(b.id)" @change="toggleBahan(b)">
                                    <span class="tile h-10 w-10 text-xs" :class="!isSelected(b.id) && '!bg-ink-100 !text-ink-400 !shadow-none'" :style="isSelected(b.id) ? tileStyle(b.id) : ''" x-text="monoBahan(b)"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold" x-text="b.nama"></span>
                                        <span class="block truncate text-xs text-ink-600"><span class="font-mono" x-text="b.kode"></span> · <span x-text="(b.kategori_nama || '').replace(/^Sumber /, '')"></span> · <span x-text="b.basis"></span><span x-show="!b.verif" class="font-semibold text-rose-700"> · belum verif.</span></span>
                                        <span class="mt-0.5 block font-mono text-[11px] text-ink-600">BK <span x-text="fmt(b.ringkas.BK, 1)"></span> · PK <span x-text="fmt(b.ringkas.PK, 1)"></span></span>
                                    </span>
                                    <span class="shrink-0 text-right" x-show="!isSelected(b.id)">
                                        <span class="block font-mono text-sm font-bold" x-text="fmt(b.harga, 0)"></span>
                                        <span class="block text-[10px] text-ink-400">Rp/kg</span>
                                    </span>
                                </label>
                                <template x-if="isSelected(b.id)">
                                    <div class="grid grid-cols-[1.4fr_1fr_1fr] gap-2 px-2.5 pb-2.5">
                                        <label class="block"><span class="mb-0.5 block text-[10px] font-semibold uppercase tracking-wide text-ink-600">Harga Rp/kg</span><input type="number" inputmode="decimal" min="0" step="any" class="input py-2 text-right font-mono" x-model.number="item(b.id).harga" @change="changed()"></label>
                                        <label class="block"><span class="mb-0.5 block text-[10px] font-semibold uppercase tracking-wide text-ink-600">Min %</span><input type="number" inputmode="decimal" min="0" max="100" step="any" class="input py-2 text-right font-mono" x-model.number="item(b.id).min" @change="changed()"></label>
                                        <label class="block"><span class="mb-0.5 block text-[10px] font-semibold uppercase tracking-wide text-ink-600">Maks %</span><input type="number" inputmode="decimal" min="0" max="100" step="any" class="input py-2 text-right font-mono" x-model.number="item(b.id).max" @change="changed()"></label>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <p x-show="!katalogTampil.length" class="py-6 text-center text-sm text-ink-600">Tidak ada bahan yang cocok.</p>
                    </div>
                    <div class="hidden max-h-[430px] overflow-auto rounded-xl ring-1 ring-ink-900/10 md:block">
                        <table class="table-std">
                            <thead class="sticky top-0 z-10"><tr>
                                <th></th><th>Bahan</th><th class="num">BK</th><th class="num">PK</th><th class="num">EM</th><th class="num">TDN</th>
                                <th class="num">Harga Rp/kg</th><th class="num">Min %</th><th class="num">Maks %</th>
                            </tr></thead>
                            <tbody>
                            <template x-for="b in katalogTampil" :key="b.id">
                                <tr :class="isSelected(b.id) && 'bg-leaf-50'">
                                    <td><input type="checkbox" class="h-5 w-5 rounded-md border-ink-900/30 text-ink-900 focus:ring-sun-300" :checked="isSelected(b.id)" @change="toggleBahan(b)"></td>
                                    <td class="min-w-[15rem]">
                                        <div class="flex items-center gap-2.5">
                                            <span class="tile h-8 w-8 text-[11px]" :class="!isSelected(b.id) && '!bg-ink-100 !text-ink-400 !shadow-none'" :style="isSelected(b.id) ? tileStyle(b.id) : ''" x-text="monoBahan(b)"></span>
                                            <div class="min-w-0">
                                                <div class="font-semibold" x-text="b.nama"></div>
                                                <div class="text-xs text-ink-600"><span class="font-mono" x-text="b.kode"></span> · <span x-text="b.kategori_nama"></span> · basis <span x-text="b.basis"></span>
                                                    <span x-show="!b.verif" class="font-semibold text-rose-700" title="Ada nilai belum terverifikasi">· belum verifikasi</span></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="num text-xs" x-text="fmt(b.ringkas.BK, 1)"></td>
                                    <td class="num text-xs" x-text="fmt(b.ringkas.PK, 1)"></td>
                                    <td class="num text-xs" x-text="fmt(b.ringkas.EM, 0)"></td>
                                    <td class="num text-xs" x-text="fmt(b.ringkas.TDN, 1)"></td>
                                    <template x-if="isSelected(b.id)">
                                        <td class="num"><input type="number" min="0" step="any" class="input-sm w-24 text-right" x-model.number="item(b.id).harga" @change="changed()"></td>
                                    </template>
                                    <template x-if="isSelected(b.id)">
                                        <td class="num"><input type="number" min="0" max="100" step="any" class="input-sm w-16 text-right" x-model.number="item(b.id).min" @change="changed()"></td>
                                    </template>
                                    <template x-if="isSelected(b.id)">
                                        <td class="num"><input type="number" min="0" max="100" step="any" class="input-sm w-16 text-right" x-model.number="item(b.id).max" @change="changed()"></td>
                                    </template>
                                    <template x-if="!isSelected(b.id)"><td class="num text-xs text-ink-400" x-text="fmt(b.harga, 0)"></td></template>
                                    <template x-if="!isSelected(b.id)"><td class="num text-xs text-ink-400" x-text="fmt(b.min, 1)"></td></template>
                                    <template x-if="!isSelected(b.id)"><td class="num text-xs text-ink-400" x-text="fmt(b.max, 1)"></td></template>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-ink-600">Nilai ringkas sesuai basis sumber bahan. Harga per kg as-fed; batas min/maks dalam % ransum pada basis <b x-text="basis"></b>. Nilai kosong (—) berarti tidak tersedia, bukan nol.</p>
                    <p x-show="snapshotError" class="rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="snapshotError"></p>
                </div>
            </section>
        </div>
    </div>

    {{-- ======================= TAB LP ======================= --}}
    <div x-show="tab==='lp'" class="space-y-8">
        <div class="card card-body flex flex-wrap items-end gap-4">
            <div class="w-full sm:w-auto">
                <label class="label">Solver</label>
                <select class="input" x-model="solver">
                    <template x-for="(label, key) in solvers" :key="key"><option :value="key" x-text="label"></option></template>
                </select>
            </div>
            <button class="btn-primary btn-lg w-full sm:w-auto" @click="runLp()" :disabled="lp.loading || !items.length || !faseId">
                <x-icon name="play" class="h-4 w-4"/> <span x-text="lp.loading ? 'Mengoptimasi…' : 'Optimasi biaya minimum'"></span>
            </button>
            <div class="max-w-xl text-xs text-ink-600">
                Model: <i>min Σ harga<sub>i</sub>·x<sub>i</sub></i> s.t. Σx<sub>i</sub> = 100%, Σ nutrisi<sub>ij</sub>·x<sub>i</sub> ≥ min<sub>j</sub> / ≤ maks<sub>j</sub>, batas<sub>min,i</sub> ≤ x<sub>i</sub> ≤ batas<sub>maks,i</sub>.
            </div>
        </div>
        <p x-show="lp.error" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700" x-text="lp.error"></p>

        <template x-if="lp.hasil">
            <div class="space-y-8">
                {{-- Kartu hasil + stempel status --}}
                <div class="panel-sun flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-8 sm:p-7">
                    <div class="grid h-36 w-36 shrink-0 -rotate-6 place-items-center self-center rounded-full border-[5px] text-center sm:h-44 sm:w-44"
                         :class="lp.hasil.status === 'optimal' ? 'border-leaf-700 text-leaf-700' : 'border-rose-700 text-rose-700'">
                        <div>
                            <div class="font-display text-xs uppercase tracking-widest sm:text-sm">Status solusi</div>
                            <div class="font-brand text-[26px] uppercase leading-none sm:text-[32px]" x-text="lp.hasil.status === 'optimal' ? 'Optimal' : 'Infeasible'"></div>
                            <div class="mt-1 text-[11px] font-semibold sm:text-xs" x-text="lp.hasil.status === 'optimal' ? 'semua kendala ok' : 'kompromi terbaik'"></div>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-ink-800" x-text="lp.hasil.status === 'optimal' ? 'Biaya minimum ransum' : 'Biaya komposisi kompromi'"></div>
                        <template x-if="lp.hasil.evaluasi">
                            <div>
                                <div class="font-mono text-5xl font-extrabold leading-tight tracking-tight sm:text-7xl" x-text="rp(lp.hasil.evaluasi.biaya.per_kg_basis, 0)"></div>
                                <div class="text-sm text-ink-800">
                                    per kg <span x-text="basis === 'DM' ? 'BK' : 'as-fed'"></span> ·
                                    <span x-text="rp(lp.hasil.evaluasi.biaya.per_kg_basis * 1000, 0) + ' per ton'"></span> ·
                                    batch <span x-text="rp(lp.hasil.evaluasi.biaya.total, 0)"></span>
                                </div>
                            </div>
                        </template>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="chip bg-ink-900 text-white" x-text="'Solver ' + lp.hasil.solver"></span>
                            <span class="chip bg-sun-600/15 text-ink-900" x-text="(snapshot?.bahan?.length ?? items.length) + ' variabel'"></span>
                            <span class="chip bg-sun-600/15 text-ink-900" x-text="(lp.hasil.kendala?.length ?? 0) + ' kendala'"></span>
                            <span class="chip bg-sun-600/15 text-ink-900" x-text="lp.hasil.iterasi + ' iterasi'"></span>
                            <span class="chip bg-sun-600/15 text-ink-900" x-text="fmt(lp.hasil.waktu_ms / 1000, 3) + ' detik'"></span>
                            <span class="chip bg-sun-600/15 text-ink-900" x-show="lp.hasil.evaluasi?.bk_ransum != null" x-text="'BK ransum ' + fmt(lp.hasil.evaluasi?.bk_ransum, 2) + '%'"></span>
                        </div>
                    </div>
                </div>

                {{-- Diagnosis infeasible --}}
                <template x-if="lp.hasil.status !== 'optimal'">
                    <div class="card card-body ring-rose-200">
                        <h3 class="card-title flex items-center gap-2 text-rose-800"><x-icon name="alert"/> Tidak ada solusi layak — diagnosis kendala</h3>
                        <p class="mt-1 text-sm text-rose-700" x-text="lp.hasil.pesan"></p>
                        <template x-for="p in (lp.hasil.diagnosis?.penyebab || [])"><p class="mt-2 text-sm text-rose-800" x-text="'• ' + p"></p></template>
                        <template x-if="lp.hasil.diagnosis?.pelanggaran?.length">
                            <div class="mt-3 overflow-x-auto rounded-xl ring-1 ring-ink-900/10">
                                <p class="px-3 py-2 text-sm text-ink-600">Komposisi kompromi terbaik (LP elastis) masih melanggar kendala berikut:</p>
                                <table class="table-std">
                                    <thead><tr><th>Nutrisi</th><th>Jenis</th><th class="num">Batas</th><th class="num">Tercapai</th><th class="num">Selisih</th><th>Saran</th></tr></thead>
                                    <tbody><template x-for="v in lp.hasil.diagnosis.pelanggaran">
                                        <tr><td class="font-semibold" x-text="v.kode"></td><td x-text="v.jenis"></td><td class="num" x-text="fmt(v.batas)"></td><td class="num" x-text="fmt(v.tercapai)"></td><td class="num text-rose-600" x-text="fmt(v.selisih)"></td><td class="text-xs" x-text="v.saran"></td></tr>
                                    </template></tbody>
                                </table>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="lp.hasil.status === 'optimal'">
                    <div class="space-y-8">
                        {{-- Komposisi optimal --}}
                        <section>
                            <div class="mb-3 flex items-end justify-between gap-3">
                                <h3 class="section-title">Komposisi optimal</h3>
                                <span class="text-sm text-ink-600" x-text="lpBahan.length + ' dari ' + items.length + ' bahan terpakai'"></span>
                            </div>
                            <div class="flex h-16 overflow-hidden rounded-2xl bg-ink-100 sm:h-20">
                                <template x-for="s in segLp" :key="s.id">
                                    <div class="tex relative flex min-w-0 items-end border-r-2 border-ink-900/80 p-2 last:border-r-0" :style="`width:${s.lebar}%;background-color:${s.bg};color:${s.fg}`" :title="s.nama + ' ' + fmt(s.persen, 2) + '%'">
                                        <span class="truncate font-mono text-base font-extrabold" x-show="s.lebar >= 4" x-text="fmt(s.persen, 0)"></span>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="table-std table-light">
                                    <thead><tr><th>Bahan</th><th class="num" x-text="'% ' + (basis === 'DM' ? 'BK' : 'AF')"></th><th class="num">Batas pakai</th><th class="num">kg batch</th><th class="num" x-text="'Rp/kg ' + (basis === 'DM' ? 'BK' : 'AF')"></th></tr></thead>
                                    <tbody>
                                    <template x-for="b in lpBahan" :key="b.id">
                                        <tr>
                                            <td><div class="flex items-center gap-3"><span class="tile h-8 w-8 text-[11px]" :style="tileStyle(b.id)" x-text="vis(b.id).mono"></span><span class="font-semibold" x-text="b.nama"></span></div></td>
                                            <td class="num text-base font-bold" x-text="fmt(b.persen)"></td>
                                            <td class="num text-ink-600" x-text="fmt(b.min, 1) + ' – ' + fmt(b.max, 1)"></td>
                                            <td class="num" x-text="fmt(b.berat_kg, 2)"></td>
                                            <td class="num" x-text="fmt(b.persen / 100 * hargaTampil(snapshot.bahan.find((x) => x.id === b.id) || {}), 2)"></td>
                                        </tr>
                                    </template>
                                    <tr class="border-t-2 border-ink-900 font-bold"><td>Total</td><td class="num" x-text="fmt(lp.hasil.evaluasi.total_persen)"></td><td></td><td class="num" x-text="fmt(lp.hasil.evaluasi.jumlah_kg, 2)"></td><td class="num" x-text="fmt(lp.hasil.evaluasi.biaya.per_kg_basis, 2)"></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        {{-- Kendala nutrisi --}}
                        <section>
                            <h3 class="section-title">Kendala nutrisi</h3>
                            <p class="mb-3 mt-1 text-sm text-ink-600">Surplus = hasil − minimum. Slack = maksimum − hasil. Nilai mendekati 0 berarti kendala itu yang <b>menentukan</b> solusi; melonggarkannya berpotensi menurunkan biaya.</p>
                            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-900/5">
                                <table class="table-std">
                                    <thead><tr><th x-text="'Nutrisi (' + (basis === 'DM' ? '% BK' : 'as-fed') + ')'"></th><th class="num">Syarat</th><th class="num">Hasil</th><th class="num">Surplus</th><th class="num">Slack</th></tr></thead>
                                    <tbody>
                                    <template x-for="n in kendalaNutrisi" :key="n.kode">
                                        <tr>
                                            <td class="whitespace-nowrap"><span class="font-semibold" x-text="n.nama"></span> <span class="text-xs text-ink-600" x-text="n.satuan"></span> <span x-show="n.menentukan" class="badge-amber ml-1">menentukan</span></td>
                                            <td class="num text-ink-600" x-text="(n.min != null ? fmt(n.min, 2) : '0') + ' – ' + (n.max != null ? fmt(n.max, 2) : '∞')"></td>
                                            <td class="num font-bold" :class="n.status === 'ok' ? 'text-leaf-700' : 'text-rose-600'" x-text="fmt(n.nilai)"></td>
                                            <td class="num" x-text="fmt(n.surplus)"></td>
                                            <td class="num" x-text="fmt(n.slack)"></td>
                                        </tr>
                                    </template>
                                    <tr><td class="font-semibold">Total komposisi <span class="badge-amber ml-1">menentukan</span></td><td class="num text-ink-600">= 100</td><td class="num font-bold text-leaf-700" x-text="fmt(lp.hasil.evaluasi.total_persen)"></td><td class="num">0,0000</td><td class="num">0,0000</td></tr>
                                    <template x-for="k in batasBahanAktif"><tr><td><span class="font-semibold" x-text="k.kendala"></span> <span class="badge-amber ml-1">batas bahan</span></td><td class="num text-ink-600" x-text="fmt(k.batas, 2)"></td><td class="num font-bold" x-text="fmt(k.nilai)"></td><td class="num">—</td><td class="num">—</td></tr></template>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <div class="grid gap-6 xl:grid-cols-5">
                            <details class="card min-w-0 xl:col-span-3" open>
                                <summary class="card-body cursor-pointer pb-3"><span class="card-title">Kandungan nutrisi ransum</span></summary>
                                @include('formulasi.partials.tabel-nutrisi-js', ['src' => 'lp.hasil.evaluasi'])
                            </details>
                            <div class="card card-body min-w-0 xl:col-span-2">
                                <h3 class="card-title mb-2">Nutrisi vs kebutuhan</h3>
                                <div class="h-80"><canvas x-ref="lpChart"></canvas></div>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="lp.hasil.evaluasi?.peringatan?.length">
                    <details class="card card-body bg-sun-50 ring-sun-300">
                        <summary class="flex cursor-pointer items-center gap-2 font-semibold text-ink-900"><x-icon name="alert" class="h-5 w-5 text-sun-600"/> <span x-text="lp.hasil.evaluasi.peringatan.length + ' peringatan data'"></span></summary>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink-800"><template x-for="p in lp.hasil.evaluasi.peringatan"><li x-text="p"></li></template></ul>
                    </details>
                </template>

                <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]" x-show="lp.hasil.status === 'optimal'">
                    <button class="btn-primary btn-lg" x-show="canSave" @click="bukaSimpan('LP')"><x-icon name="save" class="h-5 w-5"/> Simpan formulasi</button>
                    <button class="btn-secondary btn-lg" @click="dariLp()">Lanjutkan di Trial &amp; Error</button>
                    <button class="btn-ghost btn-lg" @click="simpanVersi('LP')" title="Simpan versi sementara untuk tab Bandingkan"><x-icon name="compare" class="h-5 w-5"/> Versi banding</button>
                    <span x-show="!canSave" class="self-center text-xs text-ink-600 sm:col-span-3">Mode simulasi: peran Anda belum dapat menyimpan formulasi.</span>
                </div>
            </div>
        </template>
        <div x-show="!lp.hasil && !lp.loading" class="rounded-2xl border-2 border-dashed border-ink-900/15 px-6 py-12 text-center text-ink-600">
            <div class="font-display text-2xl uppercase text-ink-900">Siap dioptimasi</div>
            Tekan <b>Optimasi biaya minimum</b> untuk mendapatkan komposisi ransum termurah yang memenuhi semua kebutuhan.
        </div>
    </div>

    {{-- ===================== TAB TRIAL ===================== --}}
    <div x-show="tab==='trial'">
        <template x-if="!snapshot"><div class="rounded-2xl border-2 border-dashed border-ink-900/15 px-6 py-12 text-center text-ink-600">Pilih fase dan minimal satu bahan pakan untuk mulai simulasi.</div></template>
        <template x-if="snapshot && trialEval">
            <div>
                {{-- Ringkasan lengket (HP & tablet) --}}
                <div class="tex-sun sticky top-[calc(3.5rem+env(safe-area-inset-top))] z-20 sm:top-[calc(4rem+env(safe-area-inset-top))] -mx-4 mb-5 bg-sun-400 px-4 pb-3 pt-3 shadow-md sm:-mx-6 sm:px-6 lg:hidden">
                    <div class="flex h-7 overflow-hidden rounded-md bg-white/60">
                        <template x-for="s in segTrial" :key="s.id"><div class="tex border-r border-ink-900/70 last:border-r-0" :style="`width:${s.lebar}%;background-color:${s.bg}`"></div></template>
                    </div>
                    <div class="mt-2 rounded-xl border-2 border-ink-900 bg-white p-3">
                        <div class="flex items-end justify-between gap-2">
                            <div><div class="text-xs text-ink-600" x-text="'Harga/kg ' + (basis === 'DM' ? 'BK' : 'as-fed')"></div><div class="font-mono text-2xl font-extrabold" x-text="rp(trialEval.biaya.per_kg_basis, 0)"></div></div>
                            <div class="text-right"><div class="text-xs text-ink-600">Total komposisi</div><div class="font-mono text-xl font-extrabold" :class="Math.abs(trialTotal-100) < 1e-4 ? 'text-leaf-700' : 'text-rose-600'" x-text="fmt(trialTotal, 1) + '%'"></div></div>
                        </div>
                        <div class="mt-2 grid grid-cols-3 gap-x-3 gap-y-0.5 border-t border-ink-900/10 pt-2 text-xs">
                            <template x-for="n in labelRows(trialEval).slice(0, 6)" :key="n.kode">
                                <div class="flex justify-between gap-1"><span class="font-semibold" x-text="n.kode"></span><span class="font-mono font-bold" :class="n.status === 'ok' ? 'text-leaf-700' : 'text-rose-600'" x-text="fmt(n.nilai, 2)"></span></div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Isi karung (desktop) --}}
                <div class="mb-8 hidden lg:block">
                    <div class="mb-2 flex items-end justify-between">
                        <div class="eyebrow">Isi karung · <span x-text="fmt(jumlahKg, 0)"></span> kg <span x-text="basis === 'DM' ? 'BK' : 'as-fed'"></span></div>
                        <div class="flex items-baseline gap-3">
                            <span class="text-sm font-semibold" :class="Math.abs(trialTotal-100) < 1e-4 ? 'text-leaf-700' : 'text-rose-600'"
                                  x-text="Math.abs(trialTotal-100) < 1e-4 ? 'Pas 100%' : (trialTotal > 100 ? 'Lebih ' + fmt(trialTotal - 100, 2) + '%' : 'Kurang ' + fmt(100 - trialTotal, 2) + '%')"></span>
                            <span class="font-mono text-4xl font-extrabold" :class="Math.abs(trialTotal-100) < 1e-4 ? 'text-leaf-700' : 'text-rose-600'" x-text="fmt(trialTotal, 2) + '%'"></span>
                        </div>
                    </div>
                    <div class="flex h-24 overflow-hidden rounded-2xl bg-ink-100 ring-1 ring-ink-900/10">
                        <template x-for="s in segTrial" :key="s.id">
                            <div class="tex relative flex min-w-0 flex-col justify-end border-r-2 border-ink-900/80 p-2.5 transition-[width] duration-200 last:border-r-0" :style="`width:${s.lebar}%;background-color:${s.bg};color:${s.fg}`" :title="s.nama + ' ' + fmt(s.persen, 2) + '%'">
                                <span class="truncate font-mono text-xl font-extrabold leading-none" x-show="s.lebar >= 5" x-text="fmt(s.persen, 1)"></span>
                                <span class="mt-1 truncate text-xs font-medium" x-show="s.lebar >= 7" x-text="s.nama"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid gap-8 lg:grid-cols-12">
                    {{-- Atur komposisi --}}
                    <div class="min-w-0 lg:col-span-7">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="section-title">Atur komposisi</h3>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-xs font-semibold ring-1 ring-ink-900/10"><input type="checkbox" class="rounded border-ink-900/30 text-ink-900 focus:ring-sun-300" x-model="trial.autoBalance"> Auto-balance 100%</label>
                                <div x-data="{ o: false }" class="relative" @click.outside="o=false">
                                    <button class="btn-secondary btn-sm py-2" @click="o=!o">Alat <x-icon name="chevron-down" class="h-4 w-4"/></button>
                                    <div x-show="o" x-transition class="absolute right-0 z-20 mt-2 w-60 rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-ink-900/10">
                                        <button class="nav-menu-link w-full" @click="normalisasi(); o=false"><x-icon name="scale" class="h-4 w-4"/> Normalisasi ke 100%</button>
                                        <button class="nav-menu-link w-full" @click="bagiRata(); o=false"><x-icon name="layers" class="h-4 w-4"/> Bagi rata</button>
                                        <button class="nav-menu-link w-full disabled:opacity-40" @click="dariLp(); o=false" :disabled="!lp.hasil?.komposisi"><x-icon name="sparkles" class="h-4 w-4"/> Salin hasil LP</button>
                                        <button class="nav-menu-link w-full" @click="cekServer(); o=false"><x-icon name="check" class="h-4 w-4"/> Verifikasi di server</button>
                                    </div>
                                </div>
                                <button class="btn-secondary btn-sm py-2" @click="kosongkan()">Kembalikan ke awal</button>
                            </div>
                        </div>
                        <p x-show="serverCheck" class="mb-3 rounded-xl px-3 py-2 text-xs font-semibold" :class="serverCheck?.ok ? 'bg-leaf-100 text-leaf-800' : 'bg-rose-50 text-rose-700'"
                           x-text="serverCheck?.error ? serverCheck.error : (serverCheck?.ok ? '✓ Hasil server identik (status: ' + serverCheck.status + ')' : '✗ Hasil server berbeda: ' + rp(serverCheck?.biaya))"></p>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <template x-for="b in bahanTrial" :key="b.id">
                                <div class="card p-4 transition" :class="{ 'ring-2 ring-rose-400': persen(b.id) > b.max + 1e-4 || persen(b.id) < b.min - 1e-4, 'bg-paper': trial.locked[b.id] }">
                                    <div class="flex items-start gap-3">
                                        <span class="tile h-11 w-11" :style="tileStyle(b.id)" x-text="vis(b.id).mono"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate font-semibold leading-tight" x-text="b.nama" :title="b.nama"></div>
                                            <div class="truncate text-xs leading-snug text-ink-600"><span x-text="(b.kategori || '').replace(/^Sumber /, '')"></span> · <span class="whitespace-nowrap font-mono" x-text="rp(hargaTampil(b), 0) + '/kg ' + (basis === 'DM' ? 'BK' : 'AF')"></span></div>
                                        </div>
                                        <label class="flex items-baseline">
                                            <input type="number" min="0" max="100" step="any" inputmode="decimal" :aria-label="'Persen ' + b.nama"
                                                   class="w-20 border-0 bg-transparent p-0 text-right font-mono text-2xl font-extrabold tabular-nums focus:ring-0 sm:w-24 sm:text-3xl"
                                                   :value="Math.round(persen(b.id) * 10) / 10" @change="setPersen(b.id, $event.target.value)" :disabled="!!trial.locked[b.id]">
                                            <span class="font-mono text-xs font-bold text-ink-600">%</span>
                                        </label>
                                    </div>
                                    <p x-show="belumVerif(b)" class="mt-1 text-xs font-semibold text-rose-700">Nilai nutrisi belum terverifikasi</p>
                                    <div class="mt-3 flex items-center gap-3">
                                        <button class="stepper" @click="geser(b.id, -0.5)" :disabled="!!trial.locked[b.id]" :aria-label="'Kurangi ' + b.nama">−</button>
                                        <input type="range" min="0" max="100" step="0.1" class="range-ink"
                                               :style="`--p:${persen(b.id)}%`" :value="persen(b.id)" @input="setPersen(b.id, $event.target.value)" :disabled="!!trial.locked[b.id]" :aria-label="'Geser ' + b.nama">
                                        <button class="stepper" @click="geser(b.id, 0.5)" :disabled="!!trial.locked[b.id]" :aria-label="'Tambah ' + b.nama">+</button>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-xs text-ink-600">
                                        <span class="font-mono" x-text="'batas ' + fmt(b.min, 1) + '–' + fmt(b.max, 1) + '%'"></span>
                                        <span class="flex items-center gap-3">
                                            <button class="font-semibold text-ink-800 hover:underline" @click="sisaKe(b.id)" title="Isi sisa agar total 100%">isi sisa</button>
                                            <button @click="toggleLock(b.id)" class="inline-flex items-center gap-1 font-semibold" :class="trial.locked[b.id] ? 'text-sun-600' : 'text-ink-400 hover:text-ink-800'" :title="trial.locked[b.id] ? 'Buka kunci' : 'Kunci'">
                                                <span x-show="trial.locked[b.id]"><x-icon name="lock" class="h-4 w-4"/></span><span x-show="!trial.locked[b.id]"><x-icon name="unlock" class="h-4 w-4"/></span>
                                                <span x-text="trial.locked[b.id] ? 'terkunci' : 'kunci'"></span>
                                            </button>
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button x-show="jumlahTersembunyi > 0 || (trial.semua && snapshot.bahan.length > 12 && trialTotal > 0)" @click="trial.semua = !trial.semua"
                                class="mt-3 w-full rounded-2xl border-2 border-dashed border-ink-900/20 px-4 py-3 text-sm font-semibold text-ink-700 hover:border-ink-900/40 hover:bg-white"
                                x-text="trial.semua ? 'Sembunyikan bahan 0%' : '+ Tampilkan ' + jumlahTersembunyi + ' bahan lain (0%)'"></button>

                        <template x-if="saran.length">
                            <div class="card card-body mt-6">
                                <h3 class="card-title flex items-center gap-2"><x-icon name="sparkles" class="h-5 w-5 text-sun-600"/> Asisten formulasi</h3>
                                <ul class="mt-2 space-y-1.5 text-sm"><template x-for="s in saran"><li class="flex gap-2"><span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="s.tipe==='kurang' ? 'bg-rose-500' : 'bg-sun-500'"></span><span x-text="s.teks"></span></li></template></ul>
                            </div>
                        </template>
                        <details class="card card-body mt-4" @toggle="$nextTick(() => redrawTrial())">
                            <summary class="cursor-pointer font-semibold">Grafik pemenuhan kebutuhan</summary>
                            <div class="mt-3 h-72"><canvas x-ref="trialChart"></canvas></div>
                        </details>
                        <template x-if="trialEval.peringatan.length">
                            <details class="card card-body mt-4 bg-sun-50 ring-sun-300">
                                <summary class="flex cursor-pointer items-center gap-2 font-semibold"><x-icon name="alert" class="h-5 w-5 text-sun-600"/> <span x-text="trialEval.peringatan.length + ' peringatan data'"></span></summary>
                                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink-800"><template x-for="p in trialEval.peringatan"><li x-text="p"></li></template></ul>
                            </details>
                        </template>
                    </div>

                    {{-- Label ransum --}}
                    <div class="min-w-0 lg:col-span-5">
                        <div class="panel-sun lg:sticky lg:top-24">
                            <div class="rotate-[-1.2deg] overflow-hidden rounded-lg border-[3px] border-ink-900 bg-white shadow-[0_10px_25px_rgba(18,33,44,0.18)]">
                                <div class="flex items-center justify-between bg-ink-900 px-4 py-3 sm:px-5">
                                    <span class="font-brand text-lg tracking-wide text-sun-400">LABEL RANSUM</span>
                                    <span class="font-mono text-xs text-white/80" x-text="(save.id ? 'FF-' + String(save.id).padStart(4, '0') : 'DRAF') + ' · ' + basis"></span>
                                </div>
                                <div class="px-4 pb-4 pt-3 sm:px-5">
                                    <div class="font-display text-2xl uppercase leading-tight" x-text="'Ransum ' + (ternak?.nama ?? '')"></div>
                                    <div class="border-b-2 border-ink-900 pb-2 text-xs text-ink-600">
                                        Analisa dalam <span x-text="basis === 'DM' ? '% bahan kering' : 'as-fed'"></span> ·
                                        <b class="text-ink-900" x-text="jumlahSyarat(trialEval).ok + ' dari ' + jumlahSyarat(trialEval).total + ' syarat terpenuhi'"></b>
                                    </div>
                                    <div class="max-h-[46vh] divide-y divide-ink-900/[0.06] overflow-y-auto lg:max-h-[52vh]">
                                        <template x-for="n in labelRows(trialEval)" :key="n.kode">
                                            <div class="py-2.5">
                                                <div class="flex items-end">
                                                    <span class="whitespace-nowrap text-sm font-semibold" x-text="n.nama"></span>
                                                    <span class="leader"></span>
                                                    <span class="whitespace-nowrap font-mono text-sm font-extrabold" :class="n.status === 'ok' ? 'text-leaf-700' : (n.status === 'lebih' ? 'text-sun-600' : 'text-rose-600')" x-text="fmt(n.nilai) + (n.satuan === '%' ? '%' : ' ' + n.satuan)"></span>
                                                </div>
                                                <div class="relative mt-2 h-2 rounded-full bg-ink-100">
                                                    <div class="absolute inset-y-0 rounded-full bg-leaf-200" :style="`left:${n.kiri}%;width:${Math.max(1, n.kanan - n.kiri)}%`"></div>
                                                    <div class="absolute top-1/2 h-4 w-3 -translate-x-1/2 -translate-y-1/2 rounded-sm border-2 border-white shadow transition-[left] duration-200" :class="n.status === 'ok' ? 'bg-leaf-700' : (n.status === 'lebih' ? 'bg-sun-500' : 'bg-rose-600')" :style="`left:${n.titik}%`"></div>
                                                </div>
                                                <div class="mt-1 flex justify-between text-[11px]">
                                                    <span class="font-mono text-ink-600" x-text="'syarat ' + (n.min != null ? fmt(n.min, 2) : '0') + '–' + (n.max != null ? fmt(n.max, 2) : '∞')"></span>
                                                    <span class="font-semibold" :class="n.status === 'ok' ? 'text-leaf-700' : (n.status === 'lebih' ? 'text-sun-600' : 'text-rose-600')" x-text="n.status === 'ok' ? 'Memenuhi' : (n.status === 'lebih' ? 'Berlebih' : 'Kurang')"></span>
                                                </div>
                                            </div>
                                        </template>
                                        <p x-show="!labelRows(trialEval).length" class="py-4 text-sm text-ink-600">Fase ini belum memiliki kebutuhan nutrisi.</p>
                                    </div>
                                    <div class="mt-3 flex items-end justify-between gap-3 border-t-2 border-ink-900 pt-3">
                                        <div>
                                            <div class="text-xs text-ink-600" x-text="'Harga per kg ' + (basis === 'DM' ? 'BK' : 'as-fed')"></div>
                                            <div class="font-mono text-4xl font-extrabold leading-none" x-text="rp(trialEval.biaya.per_kg_basis, 0)"></div>
                                        </div>
                                        <div class="text-right text-xs text-ink-600">
                                            <div x-show="basis === 'DM'">As-fed <b class="font-mono text-ink-900" x-text="rp(trialEval.biaya.per_kg_af, 0)"></b></div>
                                            <div>BK ransum <b class="font-mono text-ink-900" x-text="trialEval.bk_ransum != null ? fmt(trialEval.bk_ransum, 2) + '%' : '—'"></b></div>
                                            <div>Batch <b class="font-mono text-ink-900" x-text="rp(trialEval.biaya.total, 0)"></b></div>
                                        </div>
                                    </div>
                                    <template x-if="lp.hasil?.evaluasi && trialTotal > 0">
                                        <div class="mt-3 flex items-center justify-between gap-2 rounded-lg bg-ink-900 px-3 py-2.5 text-sm text-white">
                                            <span x-text="'Dibanding hasil LP (' + rp(lp.hasil.evaluasi.biaya.per_kg_basis, 0) + ')'"></span>
                                            <span class="font-mono font-bold text-sun-400" x-text="(trialEval.biaya.per_kg_basis - lp.hasil.evaluasi.biaya.per_kg_basis >= 0 ? '+ ' : '− ') + rp(Math.abs(trialEval.biaya.per_kg_basis - lp.hasil.evaluasi.biaya.per_kg_basis), 0)"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                <button class="btn-primary btn-lg hidden lg:inline-flex" x-show="canSave" @click="bukaSimpan('TRIAL')" :disabled="trialTotal<=0">Simpan sebagai versi Trial</button>
                                <button class="btn-amber btn-lg" @click="simpanVersi('TRIAL')" :disabled="trialTotal<=0">Simpan versi banding</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tombol aksi lengket (HP) --}}
                <div class="sticky bottom-[calc(5rem+env(safe-area-inset-bottom))] z-20 mt-6 lg:hidden" x-show="canSave">
                    <button class="btn-primary btn-lg w-full shadow-lg" @click="bukaSimpan('TRIAL')" :disabled="trialTotal<=0">Simpan sebagai versi Trial</button>
                </div>
            </div>
        </template>
    </div>

    {{-- ==================== TAB BANDING ==================== --}}
    <div x-show="tab==='banding'" class="space-y-6">
        <template x-if="kolomBanding.length < 2">
            <div class="rounded-2xl border-2 border-dashed border-ink-900/15 px-6 py-12 text-center text-ink-600">
                <div class="font-display text-2xl uppercase text-ink-900">Belum ada yang dibandingkan</div>
                Jalankan LP dan/atau isi Trial, atau simpan beberapa versi, untuk membandingkan secara berdampingan.<br>
                <span class="text-xs">Untuk membandingkan formulasi yang sudah tersimpan, gunakan menu <a class="link" href="{{ route('perbandingan.index') }}">Perbandingan</a>.</span>
            </div>
        </template>
        <template x-if="kolomBanding.length >= 2">
            <div class="space-y-6">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <template x-for="(k,i) in kolomBanding">
                        <div class="card p-4" :class="i === 0 && 'tex-sun bg-sun-400 ring-0'">
                            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700" x-text="k.label"></div>
                            <div class="font-mono text-3xl font-extrabold" x-text="rp(k.eval.biaya.per_kg_basis, 0)"></div>
                            <div class="mt-1 flex items-center justify-between text-xs">
                                <span :class="k.eval.memenuhi ? 'badge-green' : 'badge-red'" x-text="k.eval.memenuhi ? 'memenuhi' : 'belum memenuhi'"></span>
                                <span x-show="i>0" class="font-mono font-bold" :class="k.eval.biaya.per_kg_basis > kolomBanding[0].eval.biaya.per_kg_basis ? 'text-rose-600' : 'text-leaf-700'" x-text="(k.eval.biaya.per_kg_basis - kolomBanding[0].eval.biaya.per_kg_basis >= 0 ? '+' : '') + fmt(k.eval.biaya.per_kg_basis - kolomBanding[0].eval.biaya.per_kg_basis, 0)"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="card overflow-x-auto">
                    <table class="table-std">
                        <thead><tr><th>Parameter</th><template x-for="k in kolomBanding"><th class="num" x-text="k.label"></th></template></tr></thead>
                        <tbody>
                            <tr class="bg-sun-50"><td class="font-semibold">Biaya / kg AF</td><template x-for="(k,i) in kolomBanding"><td class="num font-semibold"><span x-text="rp(k.eval.biaya.per_kg_af)"></span>
                                <div x-show="i>0" class="text-xs" :class="k.eval.biaya.per_kg_af > kolomBanding[0].eval.biaya.per_kg_af ? 'text-rose-600' : 'text-leaf-700'" x-text="(k.eval.biaya.per_kg_af - kolomBanding[0].eval.biaya.per_kg_af >= 0 ? '+' : '') + fmt(k.eval.biaya.per_kg_af - kolomBanding[0].eval.biaya.per_kg_af, 2)"></div></td></template></tr>
                            <tr><td>Biaya / kg BK</td><template x-for="k in kolomBanding"><td class="num" x-text="rp(k.eval.biaya.per_kg_bk)"></td></template></tr>
                            <tr><td>Status</td><template x-for="k in kolomBanding"><td class="num"><span :class="k.eval.memenuhi ? 'badge-green' : 'badge-red'" x-text="k.eval.memenuhi ? 'memenuhi' : 'tidak'"></span></td></template></tr>
                            <tr><td colspan="99" class="bg-paper text-xs font-semibold uppercase tracking-wide text-ink-600">Komposisi (% basis <span x-text="basis"></span>)</td></tr>
                            <template x-for="b in barisBahanBanding" :key="b.id">
                                <tr><td><div class="flex items-center gap-2"><span class="tile h-6 w-6 text-[9px]" :style="tileStyle(b.id)" x-text="vis(b.id).mono"></span><span x-text="b.nama"></span></div></td><template x-for="(k,i) in kolomBanding"><td class="num"><span x-text="fmt(persenDi(k, b.id))"></span>
                                    <span x-show="i>0 && Math.abs(persenDi(k,b.id)-persenDi(kolomBanding[0],b.id))>1e-4" class="ml-1 text-xs text-ink-600" x-text="'(' + (persenDi(k,b.id)-persenDi(kolomBanding[0],b.id) >= 0 ? '+' : '') + fmt(persenDi(k,b.id)-persenDi(kolomBanding[0],b.id),2) + ')'"></span></td></template></tr>
                            </template>
                            <tr><td colspan="99" class="bg-paper text-xs font-semibold uppercase tracking-wide text-ink-600">Nutrisi</td></tr>
                            <template x-for="n in (kolomBanding[0].eval.nutrisi)" :key="n.kode">
                                <tr><td><span class="font-semibold" x-text="n.kode"></span> <span class="text-xs text-ink-600" x-text="n.satuan"></span></td>
                                    <template x-for="k in kolomBanding"><td class="num" :class="{'text-rose-600 font-semibold': nutrisiDi(k,n.kode)?.status==='kurang', 'text-sun-600 font-semibold': nutrisiDi(k,n.kode)?.status==='lebih'}" x-text="fmt(nutrisiDi(k, n.kode)?.nilai)"></td></template></tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="card card-body"><h3 class="card-title mb-2">Pemenuhan kebutuhan</h3><div class="h-80"><canvas x-ref="compareChart"></canvas></div></div>
            </div>
        </template>
        <template x-if="versions.length">
            <div class="card card-body">
                <h3 class="card-title mb-2">Versi tersimpan sementara (sesi ini)</h3>
                <ul class="divide-y divide-ink-900/[0.06] text-sm"><template x-for="(v,i) in versions"><li class="flex items-center justify-between py-2"><span><b x-text="v.label"></b> · <span class="font-mono" x-text="rp(v.eval.biaya.per_kg_af)"></span>/kg · <span x-text="v.waktu"></span></span><button class="font-semibold text-rose-600 hover:underline" @click="hapusVersi(i)">hapus</button></li></template></ul>
            </div>
        </template>
    </div>

    {{-- ===================== MODAL SIMPAN ===================== --}}
    <div x-show="save.open" class="fixed inset-0 z-50 flex items-end justify-center bg-ink-950/50 p-0 sm:items-center sm:p-4" @keydown.escape.window="save.open=false">
        <div class="w-full max-w-lg rounded-t-3xl bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-3xl sm:p-7" @click.outside="save.open=false">
            <template x-if="!save.url">
                <div class="space-y-4">
                    <h3 class="section-title">Simpan formulasi <span class="block text-leaf-700" x-text="save.metode === 'LP' ? 'Linear Programming' : 'Trial & Error'"></span></h3>
                    <div><label class="label">Nama formulasi</label><input class="input" x-model="save.nama" maxlength="255"></div>
                    <div><label class="label">Catatan (opsional)</label><textarea class="input" rows="3" x-model="save.catatan"></textarea></div>
                    <p class="text-xs text-ink-600">Server menghitung ulang hasil dan menyimpan <b>snapshot</b> data nutrisi, harga, dan kebutuhan saat ini sehingga formulasi dapat direproduksi.</p>
                    <p x-show="save.error" class="text-sm text-rose-600" x-text="save.error"></p>
                    <div class="grid grid-cols-2 gap-2"><button class="btn-secondary btn-lg" @click="save.open=false">Batal</button><button class="btn-primary btn-lg" @click="kirimSimpan()" :disabled="save.saving || !save.nama"><x-icon name="save" class="h-4 w-4"/> <span x-text="save.saving ? 'Menyimpan…' : 'Simpan'"></span></button></div>
                </div>
            </template>
            <template x-if="save.url">
                <div class="space-y-4 text-center">
                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-leaf-100 text-leaf-700"><x-icon name="check" class="h-7 w-7"/></div>
                    <h3 class="section-title">Formulasi tersimpan</h3>
                    <p class="font-mono text-sm text-ink-600" x-text="'FF-' + String(save.id).padStart(4, '0')"></p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <a class="btn-primary btn-lg" :href="save.url">Lihat detail</a>
                        <button class="btn-secondary btn-lg" @click="save.open=false">Lanjut di workspace</button>
                    </div>
                    <div class="grid grid-cols-2 gap-2" x-show="canExport">
                        <a class="btn-ghost" :href="routes.pdf.replace('__ID__', save.id)"><x-icon name="download" class="h-4 w-4"/> PDF</a>
                        <a class="btn-ghost" :href="routes.excel.replace('__ID__', save.id)"><x-icon name="download" class="h-4 w-4"/> Excel</a>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
</x-app-layout>
