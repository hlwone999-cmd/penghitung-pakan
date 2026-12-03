import axios from 'axios';
import Chart from 'chart.js/auto';
import { evaluate, nilaiBasis, hargaBasis, fmt, rp } from './calculator';
import { petaVisual, monogram } from './visual';

// Objek Chart.js disimpan di luar state Alpine agar tidak dibungkus proxy reaktif.
const charts = {};
const visualCache = { kunci: null, peta: {} };
let snapshotTimer = null;

function drawFulfillment(key, canvas, evaluasi, label) {
    if (!canvas) return;
    const rows = (evaluasi?.nutrisi || []).filter((n) => n.min != null || n.max != null);
    const data = rows.map((n) => {
        const ref = n.min ?? n.max;
        return ref ? Math.round((n.nilai / ref) * 1000) / 10 : 0;
    });
    const colors = rows.map((n) => (n.status === 'ok' ? '#22803f' : n.status === 'lebih' ? '#e0ad14' : '#e11d48'));
    const cfg = {
        type: 'bar',
        data: {
            labels: rows.map((n) => `${n.kode} ${n.min != null ? '≥' : '≤'} ${fmt(n.min ?? n.max, 2)}`),
            datasets: [{ label, data, backgroundColor: colors, borderRadius: 4 }],
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: { duration: 250 },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => { const n = rows[c.dataIndex]; return ` ${fmt(n.nilai)} ${n.satuan} (${c.raw}% dari batas)`; } } },
            },
            scales: { x: { suggestedMin: 0, suggestedMax: 130, title: { display: true, text: '% terhadap batas kebutuhan (100 = tepat batas)' } } },
        },
    };
    if (charts[key] && charts[key].canvas === canvas) {
        charts[key].data = cfg.data;
        charts[key].update();
    } else {
        charts[key]?.destroy();
        charts[key] = new Chart(canvas, cfg);
    }
}

function drawCompare(canvas, kolom) {
    if (!canvas) return;
    const kodes = [...new Set(kolom.flatMap((k) => k.eval.nutrisi.filter((n) => n.min != null || n.max != null).map((n) => n.kode)))];
    const palette = ['#12212c', '#22803f', '#f2c230', '#2a6699', '#e11d48', '#c98d36'];
    const cfg = {
        type: 'bar',
        data: {
            labels: kodes,
            datasets: kolom.map((k, i) => ({
                label: k.label,
                backgroundColor: palette[i % palette.length],
                borderRadius: 3,
                data: kodes.map((kode) => {
                    const n = k.eval.nutrisi.find((x) => x.kode === kode);
                    const ref = n?.min ?? n?.max;
                    return n && ref ? Math.round((n.nilai / ref) * 1000) / 10 : null;
                }),
            })),
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { title: { display: true, text: '% terhadap batas kebutuhan' } } } },
    };
    charts.compare?.destroy();
    charts.compare = new Chart(canvas, cfg);
}

export default (cfg) => ({
    // ---------- konfigurasi dari server ----------
    ternakList: cfg.ternak,
    kategoriList: cfg.kategori,
    katalog: cfg.bahan,
    canSave: cfg.canSave,
    canExport: cfg.canExport,
    routes: cfg.routes,
    solvers: cfg.solvers,

    // ---------- state ----------
    ternakId: null,
    faseId: null,
    info: null,
    kebutuhan: [],
    jumlahKg: cfg.jumlahKgDefault,
    items: [],
    filterKategori: '',
    filterSumber: '',
    cari: '',
    presetKelompok: null,
    snapshot: null,
    snapshotError: null,
    loadingSnapshot: false,
    tab: 'lp',
    solver: 'native',
    lp: { loading: false, hasil: null, error: null },
    trial: { komposisi: {}, locked: {}, autoBalance: true, semua: false },
    serverCheck: null,
    versions: [],
    save: { open: false, metode: 'LP', nama: '', catatan: '', saving: false, error: null, url: null, id: null },
    setupOpen: true,
    namaDefault: '',

    init() {
        const pre = cfg.prefill;
        if (pre) {
            this.ternakId = pre.ternak_id;
            this.faseId = pre.fase_id;
            this.jumlahKg = pre.jumlah_kg;
            this.namaDefault = pre.nama;
            this.items = pre.items.map((i) => ({ bahan_id: i.bahan_id, harga: i.harga, min: i.min, max: i.max }));
            this.presetKelompok = this.kelompokFase;
            pre.items.forEach((i) => { this.trial.komposisi[i.bahan_id] = Number(i.persen) || 0; });
            this.loadKebutuhan(pre.kebutuhan);
        } else if (this.ternakList.length) {
            this.ternakId = this.ternakList[0].id;
            this.faseId = this.ternakList[0].fase[0]?.id ?? null;
            this.loadKebutuhan();
        }
        this.$watch('trial.komposisi', () => this.$nextTick(() => this.redrawTrial()));
        this.$watch('tab', () => this.$nextTick(() => this.redrawAll()));
    },

    // ---------- helper tampilan ----------
    fmt, rp,
    get ternak() { return this.ternakList.find((t) => t.id === Number(this.ternakId)); },
    get basis() { return this.ternak?.basis_kebutuhan ?? 'DM'; },
    get basisLabel() { return this.basis === 'DM' ? 'Bahan Kering (DM)' : 'As-Fed (AF)'; },
    get katalogTampil() {
        const q = this.cari.toLowerCase();
        return this.katalog.filter((b) => (!this.filterKategori || b.kategori === this.filterKategori)
            && (!this.filterSumber || b.sumber === this.filterSumber)
            && (!q || b.nama.toLowerCase().includes(q) || b.kode.toLowerCase().includes(q)));
    },
    get sumberList() { return [...new Set(this.katalog.map((b) => b.sumber).filter(Boolean))].sort(); },
    // Fase dari tabel P3UB memakai bahan P3UB; fase lain memakai bahan non-P3UB.
    get kelompokFase() {
        const f = this.ternak?.fase?.find((x) => x.id === Number(this.faseId));
        return f?.nama_fase?.endsWith('(P3UB)') ? 'P3UB' : 'umum';
    },
    get fase() { return this.ternak?.fase?.find((x) => x.id === Number(this.faseId)); },

    // ---------- identitas visual (desain) ----------
    get visual() {
        // Di-cache per susunan bahan: dipanggil per baris/sel, jadi jangan hitung ulang tiap kali.
        const kunci = this.items.map((i) => i.bahan_id).join(',');
        if (visualCache.kunci !== kunci) {
            visualCache.kunci = kunci;
            visualCache.peta = petaVisual(this.items.map((i) => {
                const b = this.bahanById(i.bahan_id);
                return { id: i.bahan_id, nama: b?.nama ?? '', kategori: b?.kategori };
            }));
        }
        return visualCache.peta;
    },
    vis(id) { return this.visual[id] ?? { bg: '#9aa3aa', fg: '#fff', mono: '?' }; },
    monoBahan(b) { return this.visual[b.id]?.mono ?? monogram(b.nama); },
    tileStyle(id) { const v = this.vis(id); return `background-color:${v.bg};color:${v.fg}`; },
    /** Segmen "isi karung": bahan berpersen > 0, urut sesuai daftar bahan. */
    segmen(komposisi) {
        const total = this.items.reduce((s, i) => s + Number(komposisi?.[i.bahan_id] || 0), 0);
        const skala = Math.max(100, total);
        return this.items
            .map((i) => ({ id: i.bahan_id, nama: this.bahanById(i.bahan_id)?.nama ?? '', persen: Number(komposisi?.[i.bahan_id] || 0), ...this.vis(i.bahan_id) }))
            .filter((s) => s.persen > 1e-6)
            .map((s) => ({ ...s, lebar: s.persen / skala * 100 }));
    },
    /** Kartu bahan Trial: bila daftar panjang, bahan 0% disembunyikan agar fokus. */
    get bahanTrial() {
        const list = this.snapshot?.bahan || [];
        if (this.trial.semua || list.length <= 12 || this.trialTotal <= 0) return list;
        return list.filter((b) => this.persen(b.id) > 0 || this.trial.locked[b.id]);
    },
    get jumlahTersembunyi() { return (this.snapshot?.bahan?.length || 0) - this.bahanTrial.length; },
    get segTrial() { return this.segmen(this.trial.komposisi); },
    get segLp() { return this.segmen(this.lp.hasil?.komposisi); },
    hargaTampil(b) { return hargaBasis(b, this.snapshot?.basis ?? this.basis); },
    belumVerif(b) { return Object.values(b?.verifikasi || {}).some((v) => v === false); },
    geser(id, delta) { this.setPersen(id, Math.round((this.persen(id) + delta) * 10) / 10); },
    /** Baris "label ransum": hanya nutrisi berkebutuhan, dengan posisi pita syarat & penanda. */
    labelRows(ev) {
        return (ev?.nutrisi || []).filter((n) => n.min != null || n.max != null).map((n) => {
            const v = Number(n.nilai ?? 0);
            const atas = n.max ?? (n.min ?? 0) * 1.6;
            const skala = Math.max(atas, v, n.min ?? 0) * 1.2 || 1;
            const pos = (x) => Math.max(0, Math.min(100, x / skala * 100));
            return { ...n, kiri: pos(n.min ?? 0), kanan: pos(n.max ?? skala), titik: pos(v) };
        });
    },
    jumlahSyarat(ev) { const r = this.labelRows(ev); return { ok: r.filter((n) => n.status === 'ok').length, total: r.length }; },
    get kendalaNutrisi() {
        const ev = this.lp.hasil?.evaluasi;
        if (!ev) return [];
        const aktif = new Set((this.lp.hasil.kendala || []).filter((k) => k.aktif && k.jenis !== 'Batas bahan').map((k) => k.kode));
        return this.labelRows(ev).map((n) => ({
            ...n,
            surplus: n.min != null && n.nilai != null ? n.nilai - n.min : null,
            slack: n.max != null && n.nilai != null ? n.max - n.nilai : null,
            menentukan: aktif.has(n.kode),
        }));
    },
    get batasBahanAktif() { return (this.lp.hasil?.kendala || []).filter((k) => k.aktif && k.jenis === 'Batas bahan'); },
    get langkah() {
        const satu = !!(this.faseId && this.kebutuhan.length);
        const dua = this.items.length > 0 && !!this.snapshot;
        const tiga = (this.lp.hasil?.status === 'optimal') || Math.abs(this.trialTotal - 100) < 1e-4;
        return [
            { no: 1, label: 'Ternak & fase', done: satu },
            { no: 2, label: `Pilih ${this.items.length} bahan`, done: dua },
            { no: 3, label: 'Atur komposisi', done: tiga },
            { no: 4, label: 'Simpan & ekspor', done: !!this.save.url },
        ];
    },
    get langkahKini() { return this.langkah.find((l) => !l.done)?.no ?? 4; },
    keLangkah(no) {
        if (no <= 2) { this.setupOpen = true; this.$nextTick(() => this.$refs['langkah' + no]?.scrollIntoView({ behavior: 'smooth', block: 'start' })); return; }
        if (no === 4) { this.bukaSimpan(this.tab === 'trial' ? 'TRIAL' : 'LP'); return; }
        this.$refs.metode?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
    bahanById(id) { return this.katalog.find((b) => b.id === Number(id)); },
    isSelected(id) { return this.items.some((i) => i.bahan_id === id); },
    item(id) { return this.items.find((i) => i.bahan_id === id); },

    // ---------- langkah 1: ternak & kebutuhan ----------
    pilihTernak() {
        this.faseId = this.ternak?.fase[0]?.id ?? null;
        this.items = [];
        this.lp.hasil = null;
        this.loadKebutuhan();
    },
    async loadKebutuhan(override = null) {
        if (!this.faseId) { this.kebutuhan = []; return; }
        const { data } = await axios.get(this.routes.kebutuhan.replace('__ID__', this.faseId));
        this.info = data;
        const ov = override ? Object.fromEntries(override.map((o) => [o.nutrisi_id, o])) : {};
        this.kebutuhan = data.kebutuhan.map((k) => ({
            ...k,
            min0: k.min, max0: k.max,
            min: ov[k.nutrisi_id] ? ov[k.nutrisi_id].min : k.min,
            max: ov[k.nutrisi_id] ? ov[k.nutrisi_id].max : k.max,
        }));
        if (!override && (!this.items.length || this.presetKelompok !== this.kelompokFase)) this.presetBahan();
        this.lp.hasil = null;
        this.refreshSnapshot();
    },
    kebutuhanDiubah(k) { return k.min !== k.min0 || k.max !== k.max0; },
    resetKebutuhan() { this.kebutuhan.forEach((k) => { k.min = k.min0; k.max = k.max0; }); this.changed(); },

    // ---------- langkah 2: bahan ----------
    presetBahan() {
        const rum = this.ternak?.jenis_ternak === 'ruminansia';
        const p3ub = this.kelompokFase === 'P3UB';
        this.presetKelompok = this.kelompokFase;
        this.items = this.katalog
            .filter((b) => (b.sumber === 'P3UB') === p3ub)
            .filter((b) => p3ub ? !/konsentrat/i.test(b.nama)
                : rum ? b.kategori !== 'asam_amino' && !['PR-03', 'EN-06'].includes(b.kode)
                               : b.kategori !== 'hijauan' && !['TB-01', 'PR-07'].includes(b.kode))
            .map((b) => ({ bahan_id: b.id, harga: b.harga, min: b.min, max: b.max }));
        this.changed();
    },
    toggleBahan(b) {
        if (this.isSelected(b.id)) {
            this.items = this.items.filter((i) => i.bahan_id !== b.id);
            delete this.trial.komposisi[b.id];
        } else {
            this.items.push({ bahan_id: b.id, harga: b.harga, min: b.min, max: b.max });
        }
        this.changed();
    },
    pilihSemuaTampil(on) {
        for (const b of this.katalogTampil) {
            if (on && !this.isSelected(b.id)) this.items.push({ bahan_id: b.id, harga: b.harga, min: b.min, max: b.max });
            if (!on) this.items = this.items.filter((i) => i.bahan_id !== b.id);
        }
        this.changed();
    },
    changed() {
        this.lp.hasil = null;
        this.serverCheck = null;
        this.refreshSnapshot();
    },

    payload(denganPersen = false) {
        return {
            fase_id: this.faseId,
            jumlah_kg: this.jumlahKg,
            items: this.items.map((i) => ({
                bahan_id: i.bahan_id, harga: i.harga, min: i.min, max: i.max,
                ...(denganPersen ? { persen: Number(this.trial.komposisi[i.bahan_id] || 0) } : {}),
            })),
            kebutuhan: this.kebutuhan.map((k) => ({ nutrisi_id: k.nutrisi_id, min: k.min === '' ? null : k.min, max: k.max === '' ? null : k.max })),
        };
    },
    errorText(e) {
        const d = e.response?.data;
        if (d?.errors) return Object.values(d.errors).flat().join(' ');
        return d?.message || e.message;
    },

    refreshSnapshot() {
        clearTimeout(snapshotTimer);
        if (!this.faseId || !this.items.length) { this.snapshot = null; return; }
        this.loadingSnapshot = true;
        snapshotTimer = setTimeout(async () => {
            try {
                const { data } = await axios.post(this.routes.siapkan, this.payload());
                this.snapshot = data.snapshot;
                this.snapshotError = null;
            } catch (e) {
                this.snapshotError = this.errorText(e);
            } finally {
                this.loadingSnapshot = false;
                this.$nextTick(() => this.redrawTrial());
            }
        }, 350);
    },

    // ---------- Linear Programming ----------
    async runLp() {
        this.lp.loading = true;
        this.lp.error = null;
        try {
            const { data } = await axios.post(this.routes.optimasi, { ...this.payload(), solver: this.solver });
            this.lp.hasil = data.hasil;
            this.snapshot = data.snapshot;
            this.$nextTick(() => drawFulfillment('lp', this.$refs.lpChart, data.hasil.evaluasi, 'LP'));
        } catch (e) {
            this.lp.error = this.errorText(e);
        } finally {
            this.lp.loading = false;
        }
    },
    get lpBahan() { return (this.lp.hasil?.evaluasi?.bahan || []).filter((b) => b.persen > 0); },

    // ---------- Trial and Error ----------
    get trialEval() {
        if (!this.snapshot) return null;
        return evaluate(this.snapshot, this.trial.komposisi);
    },
    get trialTotal() { return this.items.reduce((s, i) => s + Number(this.trial.komposisi[i.bahan_id] || 0), 0); },
    get lockedTotal() { return this.items.reduce((s, i) => s + (this.trial.locked[i.bahan_id] ? Number(this.trial.komposisi[i.bahan_id] || 0) : 0), 0); },
    persen(id) { return Number(this.trial.komposisi[id] || 0); },
    setPersen(id, raw) {
        let v = Math.max(0, Math.min(100, Number(raw) || 0));
        const old = this.persen(id);
        if (this.trial.autoBalance) {
            v = Math.min(v, 100 - this.lockedTotal + (this.trial.locked[id] ? old : 0));
            const others = this.items.map((i) => i.bahan_id).filter((x) => x !== id && !this.trial.locked[x]);
            const sumOthers = others.reduce((s, x) => s + this.persen(x), 0);
            const target = 100 - this.lockedTotal - v + (this.trial.locked[id] ? old : 0);
            const komp = { ...this.trial.komposisi, [id]: Math.round(v * 1e4) / 1e4 };
            if (others.length) {
                if (sumOthers > 1e-9) others.forEach((x) => { komp[x] = Math.max(0, Math.round(this.persen(x) * (target / sumOthers) * 1e4) / 1e4); });
                else others.forEach((x) => { komp[x] = Math.max(0, Math.round(target / others.length * 1e4) / 1e4); });
            }
            this.trial.komposisi = this.fixRounding(komp, id);
        } else {
            this.trial.komposisi = { ...this.trial.komposisi, [id]: Math.round(v * 1e4) / 1e4 };
        }
    },
    fixRounding(komp, skip) {
        const ids = this.items.map((i) => i.bahan_id);
        const total = ids.reduce((s, x) => s + Number(komp[x] || 0), 0);
        const diff = Math.round((100 - total) * 1e4) / 1e4;
        if (Math.abs(diff) > 0 && Math.abs(diff) < 0.01) {
            const cand = ids.filter((x) => x !== skip && !this.trial.locked[x] && Number(komp[x]) > Math.abs(diff)).sort((a, b) => komp[b] - komp[a])[0];
            if (cand) komp[cand] = Math.round((Number(komp[cand]) + diff) * 1e4) / 1e4;
        }
        return komp;
    },
    toggleLock(id) { this.trial.locked = { ...this.trial.locked, [id]: !this.trial.locked[id] }; },
    normalisasi() {
        const free = this.items.map((i) => i.bahan_id).filter((x) => !this.trial.locked[x]);
        const sumFree = free.reduce((s, x) => s + this.persen(x), 0);
        const target = 100 - this.lockedTotal;
        if (target < 0) return;
        const komp = { ...this.trial.komposisi };
        free.forEach((x) => { komp[x] = sumFree > 0 ? Math.round(this.persen(x) * target / sumFree * 1e4) / 1e4 : Math.round(target / free.length * 1e4) / 1e4; });
        this.trial.komposisi = this.fixRounding(komp, null);
    },
    bagiRata() {
        const komp = {};
        const n = this.items.length;
        this.items.forEach((i) => { komp[i.bahan_id] = Math.round(100 / n * 1e4) / 1e4; });
        this.trial.locked = {};
        this.trial.komposisi = this.fixRounding(komp, null);
    },
    kosongkan() { this.trial.komposisi = {}; this.trial.locked = {}; },
    dariLp() {
        if (!this.lp.hasil?.komposisi) return;
        this.trial.komposisi = Object.fromEntries(Object.entries(this.lp.hasil.komposisi).map(([k, v]) => [Number(k), Number(v)]));
        this.tab = 'trial';
        this.$nextTick(() => this.$refs.metode?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },
    sisaKe(id) { this.setPersenRaw(id, Math.max(0, 100 - (this.trialTotal - this.persen(id)))); },
    setPersenRaw(id, v) { this.trial.komposisi = { ...this.trial.komposisi, [id]: Math.round(v * 1e4) / 1e4 }; },

    /** Asisten: saran perbaikan untuk nutrisi yang belum memenuhi. */
    get saran() {
        const ev = this.trialEval;
        if (!ev || !this.snapshot) return [];
        const out = [];
        for (const n of ev.nutrisi) {
            if (!n.status || n.status === 'ok') continue;
            const kandidat = this.snapshot.bahan
                .map((b) => ({ b, v: nilaiBasis(b, n.kode, this.snapshot.basis), p: this.persen(b.id) }))
                .filter((x) => x.v != null);
            if (n.status === 'kurang') {
                // Skor = kandungan × ruang sisa terhadap batas maksimum, agar tidak menyarankan bahan yang hampir mentok.
                const naik = kandidat.filter((x) => x.p < (x.b.max ?? 100) - 1e-6 && x.v > n.nilai)
                    .sort((a, b) => b.v * ((b.b.max ?? 100) - b.p) - a.v * ((a.b.max ?? 100) - a.p))[0];
                out.push({ kode: n.kode, tipe: 'kurang', teks: `${n.kode} kurang ${fmt(Math.abs(n.selisih))} ${n.satuan}.` + (naik ? ` Naikkan ${naik.b.nama} (${fmt(naik.v, 2)} ${n.satuan}).` : '') });
            } else {
                const turun = kandidat.filter((x) => x.p > 0).sort((a, b) => b.v * b.p - a.v * a.p)[0];
                out.push({ kode: n.kode, tipe: 'lebih', teks: `${n.kode} berlebih ${fmt(Math.abs(n.selisih))} ${n.satuan}.` + (turun ? ` Turunkan ${turun.b.nama} (kontributor terbesar).` : '') });
            }
        }
        return out;
    },

    async cekServer() {
        try {
            const { data } = await axios.post(this.routes.evaluasi, this.payload(true));
            const a = data.hasil.evaluasi.biaya.per_kg_af;
            const b = this.trialEval?.biaya.per_kg_af;
            this.serverCheck = { ok: Math.abs(a - b) < 1e-3 && data.hasil.evaluasi.nutrisi.every((n, i) => Math.abs(n.nilai - this.trialEval.nutrisi[i].nilai) < 1e-3), biaya: a, status: data.hasil.status };
        } catch (e) {
            this.serverCheck = { ok: false, error: this.errorText(e) };
        }
    },

    redrawTrial() { if (this.tab === 'trial' && this.trialEval) drawFulfillment('trial', this.$refs.trialChart, this.trialEval, 'Trial'); },
    redrawAll() {
        if (this.tab === 'lp' && this.lp.hasil?.evaluasi) drawFulfillment('lp', this.$refs.lpChart, this.lp.hasil.evaluasi, 'LP');
        this.redrawTrial();
        if (this.tab === 'banding') drawCompare(this.$refs.compareChart, this.kolomBanding);
    },

    // ---------- Versi lokal & perbandingan ----------
    simpanVersi(metode) {
        const ev = metode === 'LP' ? this.lp.hasil?.evaluasi : this.trialEval;
        if (!ev) return;
        const no = this.versions.filter((v) => v.metode === metode).length + 1;
        this.versions.push({ label: `${metode === 'LP' ? 'LP' : 'Trial'} v${no}`, metode, eval: JSON.parse(JSON.stringify(ev)), komposisi: metode === 'LP' ? { ...this.lp.hasil.komposisi } : { ...this.trial.komposisi }, waktu: new Date().toLocaleTimeString('id-ID') });
    },
    hapusVersi(i) { this.versions.splice(i, 1); this.$nextTick(() => this.redrawAll()); },
    get kolomBanding() {
        const k = [];
        if (this.lp.hasil?.evaluasi) k.push({ label: 'LP (terkini)', eval: this.lp.hasil.evaluasi });
        if (this.trialEval && this.trialTotal > 0) k.push({ label: 'Trial (terkini)', eval: this.trialEval });
        this.versions.forEach((v) => k.push({ label: v.label, eval: v.eval }));
        return k;
    },
    get barisBahanBanding() {
        const map = new Map();
        this.kolomBanding.forEach((k) => k.eval.bahan.filter((b) => b.persen > 0).forEach((b) => map.set(b.id, b.nama)));
        return [...map.entries()].map(([id, nama]) => ({ id, nama }));
    },
    persenDi(kol, id) { return kol.eval.bahan.find((b) => b.id === id)?.persen ?? 0; },
    nutrisiDi(kol, kode) { return kol.eval.nutrisi.find((n) => n.kode === kode); },

    // ---------- Simpan ke database ----------
    bukaSimpan(metode) {
        const t = this.ternak;
        const f = t?.fase.find((x) => x.id === Number(this.faseId));
        this.save = { open: true, metode, nama: this.namaDefault || `${metode === 'LP' ? 'LP' : 'Trial'} – ${t?.nama} ${f?.nama_fase ?? ''}`.trim(), catatan: '', saving: false, error: null, url: null };
    },
    async kirimSimpan() {
        this.save.saving = true;
        this.save.error = null;
        try {
            const body = { ...this.payload(this.save.metode === 'TRIAL'), metode: this.save.metode, nama: this.save.nama, catatan: this.save.catatan, solver: this.solver };
            const { data } = await axios.post(this.routes.simpan, body);
            this.save.url = data.url;
            this.save.id = data.id;
        } catch (e) {
            this.save.error = this.errorText(e);
        } finally {
            this.save.saving = false;
        }
    },
});
