@php
$config = [
    'ternak' => $ternak->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'jenis_ternak' => $t->jenis_ternak, 'basis_kebutuhan' => $t->basis_kebutuhan, 'fase' => $t->fase->map(fn ($f) => ['id' => $f->id, 'nama_fase' => $f->nama_fase])->values()])->values(),
    'kategori' => $kategori,
    'bahan' => $bahan,
    'prefill' => $prefill,
    'jumlahKgDefault' => $jumlahKgDefault,
    'solvers' => $solvers,
    'canSave' => auth()->user()->can('simpan formulasi'),
    'routes' => [
        'kebutuhan' => route('formulasi.kebutuhan', '__ID__'),
        'siapkan' => route('formulasi.siapkan'),
        'optimasi' => route('formulasi.optimasi'),
        'evaluasi' => route('formulasi.evaluasi'),
        'simpan' => route('formulasi.store'),
    ],
];
@endphp
<x-app-layout title="Workspace Formulasi">
<div x-data="workspace({{ Js::from($config) }})" x-cloak>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Workspace Formulasi</h1>
            <p class="muted">Pilih ternak &amp; bahan, lalu susun ransum dengan <b>Linear Programming</b> atau <b>Trial &amp; Error</b>.</p>
        </div>
        <div class="flex items-center gap-2 text-sm">
            <span class="muted">Basis perhitungan:</span>
            <span class="badge-blue" x-text="basisLabel"></span>
            <span x-show="loadingSnapshot" class="badge-gray">memuat data…</span>
        </div>
    </div>

    <div class="grid gap-6 2xl:grid-cols-12">
        {{-- LANGKAH 1 --}}
        <section class="card 2xl:col-span-5">
            <div class="card-body space-y-4">
                <h2 class="card-title flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-700 text-xs text-white">1</span> Ternak, Fase &amp; Kebutuhan</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-1">
                        <label class="label">Jenis ternak</label>
                        <select class="input" x-model.number="ternakId" @change="pilihTernak()">
                            <template x-for="t in ternakList" :key="t.id"><option :value="t.id" x-text="t.nama"></option></template>
                        </select>
                    </div>
                    <div class="sm:col-span-1">
                        <label class="label">Fase produksi</label>
                        <select class="input" x-model.number="faseId" @change="loadKebutuhan()">
                            <template x-for="f in (ternak?.fase || [])" :key="f.id"><option :value="f.id" x-text="f.nama_fase"></option></template>
                        </select>
                    </div>
                    <div>
                        <label class="label">Batch (kg as-fed)</label>
                        <input type="number" min="0.001" step="any" class="input" x-model.number="jumlahKg" @change="changed()">
                    </div>
                </div>
                <p class="text-xs text-stone-500" x-show="info?.fase?.konsumsi_bk_kg">
                    Konsumsi BK: <b x-text="fmt(info?.fase?.konsumsi_bk_kg, 2)"></b> kg/ekor/hari.
                </p>
                <div class="overflow-x-auto rounded-lg border border-stone-200">
                    <table class="table-std">
                        <thead><tr><th>Nutrisi</th><th class="num">Min</th><th class="num">Maks</th><th>Sumber</th></tr></thead>
                        <tbody>
                        <template x-for="k in kebutuhan" :key="k.nutrisi_id">
                            <tr :class="kebutuhanDiubah(k) && 'bg-amber-50'">
                                <td><span class="font-semibold" x-text="k.kode"></span> <span class="text-xs text-stone-500" x-text="k.satuan"></span></td>
                                <td class="num"><input type="number" step="any" min="0" class="input-sm w-24 text-right" x-model.number="k.min" @change="changed()"></td>
                                <td class="num"><input type="number" step="any" min="0" class="input-sm w-24 text-right" x-model.number="k.max" @change="changed()"></td>
                                <td class="text-xs">
                                    <span x-text="k.sumber"></span>
                                    <span x-show="!k.terverifikasi" class="badge-amber ml-1" title="Belum terverifikasi">!</span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!kebutuhan.length"><td colspan="4" class="text-center text-stone-500 py-4">Belum ada data kebutuhan untuk fase ini.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center justify-between text-xs text-stone-500">
                    <span>Nilai pada basis <b x-text="basis"></b>. BK dibandingkan sebagai % as-fed. Baris kuning = diubah untuk sesi ini.</span>
                    <button class="link" @click="resetKebutuhan()">Reset</button>
                </div>
            </div>
        </section>

        {{-- LANGKAH 2 --}}
        <section class="card 2xl:col-span-7">
            <div class="card-body space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="card-title flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-700 text-xs text-white">2</span> Bahan Pakan <span class="badge-gray" x-text="items.length + ' dipilih'"></span></h2>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn-secondary btn-sm" @click="presetBahan()" title="Pilih bahan yang lazim untuk jenis ternak ini"><x-icon name="sparkles" class="w-4 h-4"/> Rekomendasi</button>
                        <button class="btn-secondary btn-sm" @click="pilihSemuaTampil(true)">Pilih tampil</button>
                        <button class="btn-secondary btn-sm" @click="pilihSemuaTampil(false)">Lepas tampil</button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input type="search" class="input sm:w-56" placeholder="Cari bahan…" x-model="cari">
                    <select class="input sm:w-56" x-model="filterKategori">
                        <option value="">Semua kategori</option>
                        <template x-for="k in kategoriList" :key="k.id"><option :value="k.kode" x-text="k.nama"></option></template>
                    </select>
                    <select class="input sm:w-44" x-model="filterSumber" title="Filter sumber data">
                        <option value="">Semua sumber</option>
                        <template x-for="s in sumberList" :key="s"><option :value="s" x-text="s"></option></template>
                    </select>
                </div>
                <div class="max-h-[430px] overflow-auto rounded-lg border border-stone-200">
                    <table class="table-std">
                        <thead class="sticky top-0 z-10"><tr>
                            <th></th><th>Bahan</th><th class="num">BK</th><th class="num">PK</th><th class="num">EM</th><th class="num">TDN</th>
                            <th class="num">Harga Rp/kg</th><th class="num">Min %</th><th class="num">Maks %</th>
                        </tr></thead>
                        <tbody>
                        <template x-for="b in katalogTampil" :key="b.id">
                            <tr :class="isSelected(b.id) && 'bg-emerald-50/60'">
                                <td><input type="checkbox" class="rounded text-emerald-700 focus:ring-emerald-600" :checked="isSelected(b.id)" @change="toggleBahan(b)"></td>
                                <td class="min-w-[15rem]">
                                    <div class="font-medium" x-text="b.nama"></div>
                                    <div class="text-xs text-stone-500"><span x-text="b.kode"></span> · <span x-text="b.kategori_nama"></span> · basis <span x-text="b.basis"></span>
                                        <span x-show="!b.verif" class="text-amber-600" title="Ada nilai belum terverifikasi">· ! belum verifikasi</span></div>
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
                                <template x-if="!isSelected(b.id)"><td class="num text-xs text-stone-400" x-text="fmt(b.harga, 0)"></td></template>
                                <template x-if="!isSelected(b.id)"><td class="num text-xs text-stone-400" x-text="fmt(b.min, 1)"></td></template>
                                <template x-if="!isSelected(b.id)"><td class="num text-xs text-stone-400" x-text="fmt(b.max, 1)"></td></template>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-stone-500">Nilai ringkas sesuai basis sumber bahan. Harga per kg as-fed; batas min/maks dalam % ransum pada basis <b x-text="basis"></b>. Nilai kosong (—) berarti tidak tersedia, bukan nol.</p>
                <p x-show="snapshotError" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="snapshotError"></p>
            </div>
        </section>
    </div>

    {{-- LANGKAH 3: TAB METODE --}}
    <section class="mt-6">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <span class="mr-2 grid h-6 w-6 place-items-center rounded-full bg-emerald-700 text-xs font-semibold text-white">3</span>
            <button class="tab" :class="tab==='lp' && 'tab-active'" @click="tab='lp'">Linear Programming</button>
            <button class="tab" :class="tab==='trial' && 'tab-active'" @click="tab='trial'">Trial &amp; Error (Manual)</button>
            <button class="tab" :class="tab==='banding' && 'tab-active'" @click="tab='banding'">Perbandingan <span class="ml-1 badge-gray" x-text="kolomBanding.length"></span></button>
        </div>

        {{-- ============ TAB LP ============ --}}
        <div x-show="tab==='lp'" class="space-y-6">
            <div class="card card-body flex flex-wrap items-end gap-4">
                <div>
                    <label class="label">Solver</label>
                    <select class="input" x-model="solver">
                        <template x-for="(label, key) in solvers" :key="key"><option :value="key" x-text="label"></option></template>
                    </select>
                </div>
                <button class="btn-primary px-5 py-2.5" @click="runLp()" :disabled="lp.loading || !items.length || !faseId">
                    <x-icon name="play" class="w-4 h-4"/> <span x-text="lp.loading ? 'Mengoptimasi…' : 'Optimasi (minimisasi biaya)'"></span>
                </button>
                <div class="text-xs text-stone-500 max-w-xl">
                    Model: <i>min Σ harga<sub>i</sub>·x<sub>i</sub></i> s.t. Σx<sub>i</sub> = 100%, Σ nutrisi<sub>ij</sub>·x<sub>i</sub> ≥ min<sub>j</sub> / ≤ maks<sub>j</sub>, batas<sub>min,i</sub> ≤ x<sub>i</sub> ≤ batas<sub>maks,i</sub>.
                </div>
            </div>
            <p x-show="lp.error" class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700" x-text="lp.error"></p>

            <template x-if="lp.hasil">
                <div class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <div class="card card-body">
                            <div class="muted">Status solusi</div>
                            <div class="mt-1 text-xl font-bold" :class="lp.hasil.status==='optimal' ? 'text-emerald-700' : 'text-rose-600'" x-text="lp.hasil.status.toUpperCase()"></div>
                            <div class="text-xs text-stone-500" x-text="lp.hasil.solver + ' · ' + lp.hasil.iterasi + ' iterasi · ' + lp.hasil.waktu_ms + ' ms'"></div>
                        </div>
                        <template x-if="lp.hasil.evaluasi">
                            <div class="contents">
                                <div class="card card-body"><div class="muted">Biaya / kg as-fed <span x-show="lp.hasil.status !== 'optimal'" class="badge-amber">kompromi</span></div><div class="mt-1 text-xl font-bold tabular" x-text="rp(lp.hasil.evaluasi.biaya.per_kg_af)"></div></div>
                                <div class="card card-body"><div class="muted">Biaya / kg BK</div><div class="mt-1 text-xl font-bold tabular" x-text="rp(lp.hasil.evaluasi.biaya.per_kg_bk)"></div></div>
                                <div class="card card-body"><div class="muted">Total biaya batch</div><div class="mt-1 text-xl font-bold tabular" x-text="rp(lp.hasil.evaluasi.biaya.total)"></div><div class="text-xs text-stone-500" x-text="fmt(lp.hasil.evaluasi.jumlah_kg,2)+' kg as-fed'"></div></div>
                                <div class="card card-body"><div class="muted">BK ransum</div><div class="mt-1 text-xl font-bold tabular" x-text="fmt(lp.hasil.evaluasi.bk_ransum)+' %'"></div></div>
                            </div>
                        </template>
                    </div>

                    {{-- Diagnosis infeasible --}}
                    <template x-if="lp.hasil.status !== 'optimal'">
                        <div class="card card-body border-rose-200 bg-rose-50/50">
                            <h3 class="card-title text-rose-800 flex items-center gap-2"><x-icon name="alert"/> Tidak ada solusi layak — diagnosis kendala</h3>
                            <p class="text-sm text-rose-700 mt-1" x-text="lp.hasil.pesan"></p>
                            <template x-for="p in (lp.hasil.diagnosis?.penyebab || [])"><p class="mt-2 text-sm text-rose-800" x-text="'• ' + p"></p></template>
                            <template x-if="lp.hasil.diagnosis?.pelanggaran?.length">
                                <div class="mt-3 overflow-x-auto">
                                    <p class="text-sm text-stone-600 mb-2">Komposisi kompromi terbaik (LP elastis) masih melanggar kendala berikut:</p>
                                    <table class="table-std bg-white rounded-lg">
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
                        <div class="grid gap-6 xl:grid-cols-2">
                            <div class="card">
                                <div class="card-body pb-2 flex items-center justify-between"><h3 class="card-title">Komposisi optimal</h3><span class="badge-gray" x-text="lpBahan.length + ' bahan terpakai'"></span></div>
                                <div class="overflow-x-auto">
                                    <table class="table-std">
                                        <thead><tr><th>Bahan</th><th class="num" x-text="'% ' + basis"></th><th class="num">% AF</th><th class="num">% BK</th><th class="num">kg</th><th class="num">Biaya (Rp)</th></tr></thead>
                                        <tbody>
                                        <template x-for="b in lpBahan" :key="b.id">
                                            <tr>
                                                <td><div class="font-medium" x-text="b.nama"></div><div class="mt-1 h-1.5 rounded bg-stone-100"><div class="h-1.5 rounded bg-emerald-600" :style="`width:${b.persen}%`"></div></div></td>
                                                <td class="num font-semibold" x-text="fmt(b.persen)"></td><td class="num" x-text="fmt(b.persen_af)"></td><td class="num" x-text="fmt(b.persen_bk)"></td>
                                                <td class="num" x-text="fmt(b.berat_kg)"></td><td class="num" x-text="fmt(b.biaya, 2)"></td>
                                            </tr>
                                        </template>
                                        <tr class="font-semibold bg-stone-50"><td>Total</td><td class="num" x-text="fmt(lp.hasil.evaluasi.total_persen)"></td><td class="num">100</td><td class="num">100</td><td class="num" x-text="fmt(lp.hasil.evaluasi.jumlah_kg)"></td><td class="num" x-text="fmt(lp.hasil.evaluasi.biaya.total, 2)"></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card card-body">
                                <h3 class="card-title mb-2">Nutrisi vs kebutuhan</h3>
                                <div class="h-72"><canvas x-ref="lpChart"></canvas></div>
                            </div>
                            <div class="card xl:col-span-2">
                                <div class="card-body pb-2"><h3 class="card-title">Kandungan nutrisi ransum</h3></div>
                                @include('formulasi.partials.tabel-nutrisi-js', ['src' => 'lp.hasil.evaluasi'])
                            </div>
                            <div class="card xl:col-span-2">
                                <div class="card-body pb-2"><h3 class="card-title">Analisis kendala (slack / surplus)</h3><p class="muted">Kendala <b>aktif</b> (binding) membatasi solusi; melonggarkannya berpotensi menurunkan biaya.</p></div>
                                <div class="overflow-x-auto">
                                    <table class="table-std">
                                        <thead><tr><th>Kendala</th><th>Jenis</th><th class="num">Batas</th><th class="num">Nilai</th><th>Slack/Surplus</th><th class="num">Besar</th><th>Status</th></tr></thead>
                                        <tbody><template x-for="k in lp.hasil.kendala">
                                            <tr><td class="font-medium" x-text="k.kendala"></td><td x-text="k.jenis"></td><td class="num" x-text="fmt(k.batas)"></td><td class="num" x-text="fmt(k.nilai)"></td><td x-text="k.label_selisih"></td><td class="num" x-text="fmt(k.selisih)"></td>
                                                <td><span :class="k.aktif ? 'badge-amber' : 'badge-gray'" x-text="k.aktif ? 'aktif (binding)' : 'longgar'"></span></td></tr>
                                        </template></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="lp.hasil.evaluasi?.peringatan?.length">
                        <div class="card card-body border-amber-200 bg-amber-50/60">
                            <h3 class="card-title text-amber-800 flex items-center gap-2"><x-icon name="alert"/> Peringatan data</h3>
                            <ul class="mt-2 list-disc pl-5 text-sm text-amber-900 space-y-1"><template x-for="p in lp.hasil.evaluasi.peringatan"><li x-text="p"></li></template></ul>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-2" x-show="lp.hasil.status === 'optimal'">
                        <button class="btn-secondary" @click="dariLp()"><x-icon name="sparkles" class="w-4 h-4"/> Gunakan sebagai awal Trial</button>
                        <button class="btn-secondary" @click="simpanVersi('LP')"><x-icon name="compare" class="w-4 h-4"/> Simpan versi untuk dibandingkan</button>
                        <button class="btn-primary" x-show="canSave" @click="bukaSimpan('LP')"><x-icon name="save" class="w-4 h-4"/> Simpan Formulasi LP</button>
                        <span x-show="!canSave" class="text-xs text-stone-500 self-center">Mode simulasi: peran Anda belum dapat menyimpan formulasi.</span>
                    </div>
                </div>
            </template>
            <div x-show="!lp.hasil && !lp.loading" class="card card-body text-center text-stone-500">Tekan <b>Optimasi</b> untuk mendapatkan komposisi ransum dengan biaya minimum.</div>
        </div>

        {{-- ============ TAB TRIAL ============ --}}
        <div x-show="tab==='trial'">
            <template x-if="!snapshot"><div class="card card-body text-center text-stone-500">Pilih fase dan minimal satu bahan pakan untuk mulai simulasi.</div></template>
            <template x-if="snapshot && trialEval">
                <div class="grid gap-6 xl:grid-cols-12">
                    <div class="xl:col-span-7 space-y-4">
                        <div class="card card-body space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium mr-2"><input type="checkbox" class="rounded text-emerald-700" x-model="trial.autoBalance"> Auto-balance 100%</label>
                                <button class="btn-secondary btn-sm" @click="normalisasi()" title="Skala bahan yang tidak dikunci agar total 100%"><x-icon name="scale" class="w-4 h-4"/> Normalisasi</button>
                                <button class="btn-secondary btn-sm" @click="bagiRata()">Bagi rata</button>
                                <button class="btn-secondary btn-sm" @click="dariLp()" :disabled="!lp.hasil?.komposisi">Salin hasil LP</button>
                                <button class="btn-secondary btn-sm" @click="kosongkan()">Kosongkan</button>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm"><span class="font-medium">Total komposisi</span><span class="font-bold tabular" :class="Math.abs(trialTotal-100) < 1e-4 ? 'text-emerald-700' : 'text-rose-600'" x-text="fmt(trialTotal) + ' %'"></span></div>
                                <div class="mt-1 h-2.5 rounded-full bg-stone-100 overflow-hidden"><div class="h-full transition-all" :class="Math.abs(trialTotal-100) < 1e-4 ? 'bg-emerald-600' : (trialTotal > 100 ? 'bg-rose-500' : 'bg-amber-400')" :style="`width:${Math.min(trialTotal,100)}%`"></div></div>
                            </div>
                            <p class="text-xs text-stone-500">Geser slider atau ketik persentase (basis <b x-text="basis"></b>). Ikon gembok mengunci bahan agar tidak ikut disesuaikan oleh auto-balance/normalisasi.</p>
                        </div>
                        <div class="card divide-y divide-stone-100">
                            <template x-for="b in snapshot.bahan" :key="b.id">
                                <div class="px-4 py-3" :class="trial.locked[b.id] && 'bg-stone-50'">
                                    <div class="flex items-center gap-3">
                                        <button @click="toggleLock(b.id)" class="rounded p-1 hover:bg-stone-200" :title="trial.locked[b.id] ? 'Buka kunci' : 'Kunci'">
                                            <span x-show="trial.locked[b.id]"><x-icon name="lock" class="w-4 h-4 text-amber-600"/></span>
                                            <span x-show="!trial.locked[b.id]"><x-icon name="unlock" class="w-4 h-4 text-stone-400"/></span>
                                        </button>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="truncate font-medium" x-text="b.nama"></span>
                                                <span class="text-xs text-stone-500 whitespace-nowrap" x-text="'batas ' + fmt(b.min,1) + '–' + fmt(b.max,1) + '% · ' + rp(b.harga,0) + '/kg'"></span>
                                            </div>
                                            <input type="range" min="0" max="100" step="0.1" class="w-full accent-emerald-700"
                                                   :value="persen(b.id)" @input="setPersen(b.id, $event.target.value)" :disabled="trial.locked[b.id]">
                                        </div>
                                        <input type="number" min="0" max="100" step="any" class="input-sm w-24 text-right"
                                               :class="(persen(b.id) > b.max + 1e-4 || persen(b.id) < b.min - 1e-4) && 'border-rose-400 bg-rose-50'"
                                               :value="persen(b.id)" @change="setPersen(b.id, $event.target.value)" :disabled="trial.locked[b.id]">
                                        <button class="text-xs link" @click="sisaKe(b.id)" title="Isi sisa agar total 100%">sisa</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="xl:col-span-5 space-y-4">
                        <div class="xl:sticky xl:top-4 space-y-4">
                            <div class="card card-body">
                                <div class="flex items-center justify-between">
                                    <h3 class="card-title">Hasil real-time</h3>
                                    <span :class="trialEval.memenuhi ? 'badge-green' : 'badge-red'" x-text="trialEval.memenuhi ? 'Memenuhi kebutuhan' : 'Belum memenuhi'"></span>
                                </div>
                                <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                    <div class="rounded-lg bg-stone-50 p-3"><div class="muted">Biaya/kg AF</div><div class="text-lg font-bold tabular" x-text="rp(trialEval.biaya.per_kg_af)"></div></div>
                                    <div class="rounded-lg bg-stone-50 p-3"><div class="muted">Biaya/kg BK</div><div class="text-lg font-bold tabular" x-text="rp(trialEval.biaya.per_kg_bk)"></div></div>
                                    <div class="rounded-lg bg-stone-50 p-3"><div class="muted">Total batch</div><div class="font-bold tabular" x-text="rp(trialEval.biaya.total)"></div></div>
                                    <div class="rounded-lg bg-stone-50 p-3"><div class="muted">BK ransum</div><div class="font-bold tabular" x-text="fmt(trialEval.bk_ransum) + ' %'"></div></div>
                                </div>
                                <template x-if="lp.hasil?.evaluasi && trialTotal > 0">
                                    <p class="mt-2 text-xs" :class="trialEval.biaya.per_kg_af > lp.hasil.evaluasi.biaya.per_kg_af ? 'text-amber-700' : 'text-emerald-700'"
                                       x-text="'Selisih dengan LP: ' + rp(trialEval.biaya.per_kg_af - lp.hasil.evaluasi.biaya.per_kg_af) + '/kg AF'"></p>
                                </template>
                            </div>
                            <div class="card">
                                <div class="overflow-x-auto max-h-96">
                                    <table class="table-std">
                                        <thead class="sticky top-0"><tr><th>Nutrisi</th><th class="num">Nilai</th><th class="num">Min</th><th class="num">Maks</th><th></th></tr></thead>
                                        <tbody><template x-for="n in trialEval.nutrisi" :key="n.kode">
                                            <tr :class="n.status==='kurang' ? 'bg-rose-50' : (n.status==='lebih' ? 'bg-amber-50' : (n.status==='ok' ? 'bg-emerald-50/50' : ''))">
                                                <td><span class="font-semibold" x-text="n.kode"></span> <span class="text-xs text-stone-500" x-text="n.satuan"></span> <span x-show="!n.lengkap" class="text-amber-600" title="Ada bahan tanpa data">*</span></td>
                                                <td class="num font-semibold" x-text="fmt(n.nilai)"></td>
                                                <td class="num text-stone-500" x-text="fmt(n.min, 2)"></td>
                                                <td class="num text-stone-500" x-text="fmt(n.max, 2)"></td>
                                                <td><span x-show="n.status==='ok'" class="text-emerald-700">●</span><span x-show="n.status==='kurang'" class="text-rose-600" title="Kurang">▼</span><span x-show="n.status==='lebih'" class="text-amber-600" title="Lebih">▲</span></td>
                                            </tr>
                                        </template></tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card card-body"><div class="h-64"><canvas x-ref="trialChart"></canvas></div></div>
                            <template x-if="saran.length">
                                <div class="card card-body border-sky-200 bg-sky-50/60">
                                    <h3 class="card-title text-sky-900 flex items-center gap-2"><x-icon name="sparkles"/> Asisten formulasi</h3>
                                    <ul class="mt-2 space-y-1 text-sm"><template x-for="s in saran"><li :class="s.tipe==='kurang' ? 'text-rose-800' : 'text-amber-800'" x-text="s.teks"></li></template></ul>
                                </div>
                            </template>
                            <template x-if="trialEval.peringatan.length">
                                <details class="card card-body border-amber-200 bg-amber-50/60">
                                    <summary class="cursor-pointer font-semibold text-amber-800" x-text="trialEval.peringatan.length + ' peringatan'"></summary>
                                    <ul class="mt-2 list-disc pl-5 text-sm text-amber-900 space-y-1"><template x-for="p in trialEval.peringatan"><li x-text="p"></li></template></ul>
                                </details>
                            </template>
                            <div class="flex flex-wrap gap-2">
                                <button class="btn-secondary" @click="cekServer()" title="Hitung ulang di server untuk memastikan hasil identik"><x-icon name="check" class="w-4 h-4"/> Verifikasi di server</button>
                                <button class="btn-secondary" @click="simpanVersi('TRIAL')" :disabled="trialTotal<=0"><x-icon name="compare" class="w-4 h-4"/> Simpan versi</button>
                                <button class="btn-primary" x-show="canSave" @click="bukaSimpan('TRIAL')" :disabled="trialTotal<=0"><x-icon name="save" class="w-4 h-4"/> Simpan Formulasi Trial</button>
                            </div>
                            <p x-show="serverCheck" class="text-xs" :class="serverCheck?.ok ? 'text-emerald-700' : 'text-rose-600'"
                               x-text="serverCheck?.error ? serverCheck.error : (serverCheck?.ok ? '✓ Hasil server identik (status: ' + serverCheck.status + ')' : '✗ Hasil server berbeda: ' + rp(serverCheck?.biaya))"></p>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- ============ TAB BANDING ============ --}}
        <div x-show="tab==='banding'" class="space-y-6">
            <template x-if="kolomBanding.length < 2">
                <div class="card card-body text-center text-stone-500">Jalankan LP dan/atau isi Trial, atau simpan beberapa versi, untuk membandingkan secara berdampingan.<br><span class="text-xs">Untuk membandingkan formulasi yang sudah tersimpan, gunakan menu <a class="link" href="{{ route('perbandingan.index') }}">Perbandingan</a>.</span></div>
            </template>
            <template x-if="kolomBanding.length >= 2">
                <div class="space-y-6">
                    <div class="card overflow-x-auto">
                        <table class="table-std">
                            <thead><tr><th>Parameter</th><template x-for="k in kolomBanding"><th class="num" x-text="k.label"></th></template></tr></thead>
                            <tbody>
                                <tr class="bg-stone-50"><td class="font-semibold">Biaya / kg AF</td><template x-for="(k,i) in kolomBanding"><td class="num font-semibold"><span x-text="rp(k.eval.biaya.per_kg_af)"></span>
                                    <div x-show="i>0" class="text-xs" :class="k.eval.biaya.per_kg_af > kolomBanding[0].eval.biaya.per_kg_af ? 'text-rose-600' : 'text-emerald-700'" x-text="(k.eval.biaya.per_kg_af - kolomBanding[0].eval.biaya.per_kg_af >= 0 ? '+' : '') + fmt(k.eval.biaya.per_kg_af - kolomBanding[0].eval.biaya.per_kg_af, 2)"></div></td></template></tr>
                                <tr><td>Biaya / kg BK</td><template x-for="k in kolomBanding"><td class="num" x-text="rp(k.eval.biaya.per_kg_bk)"></td></template></tr>
                                <tr><td>Status</td><template x-for="k in kolomBanding"><td class="num"><span :class="k.eval.memenuhi ? 'badge-green' : 'badge-red'" x-text="k.eval.memenuhi ? 'memenuhi' : 'tidak'"></span></td></template></tr>
                                <tr><td colspan="99" class="bg-stone-100 text-xs font-semibold uppercase text-stone-500">Komposisi (% basis <span x-text="basis"></span>)</td></tr>
                                <template x-for="b in barisBahanBanding" :key="b.id">
                                    <tr><td x-text="b.nama"></td><template x-for="(k,i) in kolomBanding"><td class="num"><span x-text="fmt(persenDi(k, b.id))"></span>
                                        <span x-show="i>0 && Math.abs(persenDi(k,b.id)-persenDi(kolomBanding[0],b.id))>1e-4" class="ml-1 text-xs text-stone-500" x-text="'(' + (persenDi(k,b.id)-persenDi(kolomBanding[0],b.id) >= 0 ? '+' : '') + fmt(persenDi(k,b.id)-persenDi(kolomBanding[0],b.id),2) + ')'"></span></td></template></tr>
                                </template>
                                <tr><td colspan="99" class="bg-stone-100 text-xs font-semibold uppercase text-stone-500">Nutrisi</td></tr>
                                <template x-for="n in (kolomBanding[0].eval.nutrisi)" :key="n.kode">
                                    <tr><td><span class="font-semibold" x-text="n.kode"></span> <span class="text-xs text-stone-500" x-text="n.satuan"></span></td>
                                        <template x-for="k in kolomBanding"><td class="num" :class="{'text-rose-600 font-semibold': nutrisiDi(k,n.kode)?.status==='kurang', 'text-amber-600 font-semibold': nutrisiDi(k,n.kode)?.status==='lebih'}" x-text="fmt(nutrisiDi(k, n.kode)?.nilai)"></td></template></tr>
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
                    <ul class="divide-y divide-stone-100 text-sm"><template x-for="(v,i) in versions"><li class="flex items-center justify-between py-2"><span><b x-text="v.label"></b> · <span x-text="rp(v.eval.biaya.per_kg_af)"></span>/kg · <span x-text="v.waktu"></span></span><button class="link text-rose-600" @click="hapusVersi(i)">hapus</button></li></template></ul>
                </div>
            </template>
        </div>
    </section>

    {{-- MODAL SIMPAN --}}
    <div x-show="save.open" class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" @keydown.escape.window="save.open=false">
        <div class="card card-body w-full max-w-lg" @click.outside="save.open=false">
            <template x-if="!save.url">
                <div class="space-y-4">
                    <h3 class="card-title">Simpan formulasi <span x-text="save.metode === 'LP' ? 'Linear Programming' : 'Trial & Error'"></span></h3>
                    <div><label class="label">Nama formulasi</label><input class="input" x-model="save.nama" maxlength="255"></div>
                    <div><label class="label">Catatan (opsional)</label><textarea class="input" rows="3" x-model="save.catatan"></textarea></div>
                    <p class="text-xs text-stone-500">Server menghitung ulang hasil dan menyimpan <b>snapshot</b> data nutrisi, harga, dan kebutuhan saat ini sehingga formulasi dapat direproduksi.</p>
                    <p x-show="save.error" class="text-sm text-rose-600" x-text="save.error"></p>
                    <div class="flex justify-end gap-2"><button class="btn-secondary" @click="save.open=false">Batal</button><button class="btn-primary" @click="kirimSimpan()" :disabled="save.saving || !save.nama"><x-icon name="save" class="w-4 h-4"/> <span x-text="save.saving ? 'Menyimpan…' : 'Simpan'"></span></button></div>
                </div>
            </template>
            <template x-if="save.url">
                <div class="space-y-4 text-center">
                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check"/></div>
                    <h3 class="card-title">Formulasi tersimpan</h3>
                    <div class="flex justify-center gap-2"><button class="btn-secondary" @click="save.open=false">Lanjut di workspace</button><a class="btn-primary" :href="save.url">Lihat detail</a></div>
                </div>
            </template>
        </div>
    </div>
</div>
</x-app-layout>
