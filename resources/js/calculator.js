/**
 * Kalkulator nutrisi & biaya di browser untuk Trial and Error real-time.
 * Logika identik dengan App\Services\Formulasi\NutrientCalculator (PHP);
 * server tetap menghitung ulang saat formulasi disimpan.
 */
const BK = 'BK';
const r4 = (v) => { const x = Math.round(v * 1e4) / 1e4; return Object.is(x, -0) ? 0 : x; };

export function bk(b) {
    const v = b.nilai?.[BK];
    return v == null || v <= 0 ? null : Number(v);
}

export function nilaiBasis(b, kode, basis) {
    const bkv = bk(b);
    if (kode === BK) return basis === 'DM' ? 100 : bkv;
    const v = b.nilai?.[kode];
    if (v == null) return null;
    const asal = b.basis || 'AF';
    if (asal === basis) return Number(v);
    if (bkv == null) return null;
    return asal === 'AF' ? v / (bkv / 100) : v * (bkv / 100);
}

export function hargaBasis(b, basis) {
    const h = Number(b.harga || 0);
    if (basis === 'AF') return h;
    const bkv = bk(b);
    return bkv ? h / (bkv / 100) : h;
}

function totalSatuan(satuan) {
    const s = (satuan || '').toLowerCase().trim();
    if (s === '%') return [100, 'kg'];
    if (s.startsWith('kkal') || s.startsWith('kcal')) return [1, 'kkal'];
    if (s.startsWith('mcal')) return [1, 'Mcal'];
    if (s.startsWith('mj')) return [1, 'MJ'];
    if (s.startsWith('mg') || s === 'ppm') return [1, 'mg'];
    return [1, satuan];
}

export function evaluate(snapshot, komposisi) {
    const basis = snapshot.basis;
    const jumlahKg = Number(snapshot.jumlah_kg || 100);
    const list = snapshot.bahan;
    const p = (b) => Math.max(0, Number(komposisi[b.id] || 0));
    const peringatan = [];

    const total = list.reduce((s, b) => s + p(b), 0);
    const massAf = {}, massDm = {};
    for (const b of list) {
        const bkv = bk(b) ?? 100;
        if (basis === 'AF') { massAf[b.id] = p(b); massDm[b.id] = p(b) * bkv / 100; }
        else { massDm[b.id] = p(b); massAf[b.id] = bkv > 0 ? p(b) / (bkv / 100) : 0; }
    }
    const sumAf = Object.values(massAf).reduce((a, c) => a + c, 0);
    const sumDm = Object.values(massDm).reduce((a, c) => a + c, 0);
    const tanpaBk = list.filter((b) => p(b) > 1e-6 && bk(b) == null).map((b) => b.nama);
    const bkDiketahui = tanpaBk.length === 0;
    const hilangPerBahan = {}, belumPerBahan = {};
    if (!bkDiketahui) peringatan.push(`BK tidak tersedia untuk: ${tanpaBk.join(', ')} — nilai basis bahan kering (DM) tidak dapat dihitung.`);
    const bkRansum = bkDiketahui ? (sumAf > 0 ? sumDm / sumAf * 100 : 0) : null;
    const rn = (v) => v == null ? null : r4(v);

    let totalBiaya = 0, biayaBasis = 0;
    const bahan = list.map((b) => {
        const pctAf = sumAf > 0 ? massAf[b.id] / sumAf * 100 : 0;
        const pctDm = sumDm > 0 ? massDm[b.id] / sumDm * 100 : 0;
        const berat = pctAf / 100 * jumlahKg;
        const biaya = berat * Number(b.harga);
        totalBiaya += biaya;
        biayaBasis += p(b) / 100 * hargaBasis(b, basis);
        if (p(b) > 1e-6 || (b.min || 0) > 0) {
            if (p(b) < (b.min || 0) - 1e-4) peringatan.push(`${b.nama} (${r4(p(b))}%) di bawah batas minimum penggunaan ${b.min}%.`);
            if (p(b) > (b.max ?? 100) + 1e-4) peringatan.push(`${b.nama} (${r4(p(b))}%) melebihi batas maksimum penggunaan ${b.max}%.`);
        }
        return { id: b.id, kode: b.kode, nama: b.nama, kategori: b.kategori, persen: r4(p(b)), persen_af: r4(pctAf), persen_bk: bkDiketahui ? r4(pctDm) : null, berat_kg: r4(berat), harga_per_kg: r4(Number(b.harga)), biaya: r4(biaya), min: b.min, max: b.max };
    });
    if (Math.abs(total - 100) > 1e-4) peringatan.push(`Total komposisi ${r4(total)}% (harus tepat 100%).`);

    const keb = Object.fromEntries((snapshot.kebutuhan || []).map((k) => [k.kode, k]));
    let memenuhi = total > 0;
    const nutrisi = snapshot.nutrisi.map((n) => {
        const kode = n.kode;
        let nb = 0;
        const hilang = [], belum = [];
        let sens = 0; // Σ|nilai bahan| → efek pembulatan komposisi (4 desimal %)
        for (const b of list) {
            if (p(b) <= 1e-6) continue;
            const v = nilaiBasis(b, kode, basis);
            if (v == null) { hilang.push(b.nama); continue; }
            if (kode !== BK && b.verifikasi && b.verifikasi[kode] === false) belum.push(b.nama);
            nb += p(b) / 100 * v;
            sens += Math.abs(v);
        }
        let af, dm, banding;
        if (kode === BK) { af = bkRansum; dm = bkDiketahui ? 100 : null; banding = bkRansum; }
        else if (basis === 'AF') { af = nb; dm = bkRansum == null ? null : (bkRansum > 0 ? nb / (bkRansum / 100) : 0); banding = af; }
        else { dm = nb; af = nb * bkRansum / 100; banding = dm; }
        const [pembagi, satTotal] = totalSatuan(n.satuan);
        const req = keb[kode];
        const min = req?.min ?? null, max = req?.max ?? null;
        let status = null, selisih = null;
        if (req && (min != null || max != null) && banding == null) {
            memenuhi = false; status = 'kurang';
            peringatan.push(`Kebutuhan ${kode} tidak dapat diperiksa karena data BK bahan tidak lengkap.`);
        } else if (req && (min != null || max != null)) {
            const tol = (x) => Math.max(1e-4, Math.abs(x) * 1e-6, sens * 1e-6);
            if (min != null && banding < min - tol(min)) { status = 'kurang'; selisih = banding - min; }
            else if (max != null && banding > max + tol(max)) { status = 'lebih'; selisih = banding - max; }
            else { status = 'ok'; selisih = 0; }
            if (status !== 'ok') memenuhi = false;
            hilang.forEach((nb) => (hilangPerBahan[nb] ??= []).push(kode));
            belum.forEach((nb) => (belumPerBahan[nb] ??= []).push(kode));
        }
        return { kode, nama: n.nama, satuan: n.satuan, nilai: rn(banding), nilai_af: rn(af), nilai_bk: rn(dm), total: af == null ? null : r4(af * jumlahKg / pembagi), satuan_total: satTotal, min, max, status, selisih: selisih == null ? null : r4(selisih), lengkap: hilang.length === 0, tidak_tersedia: hilang };
    });

    for (const [nb, kodes] of Object.entries(hilangPerBahan)) peringatan.push(`Data tidak tersedia pada ${nb}: ${kodes.join(', ')} (dihitung 0, hasil tidak lengkap).`);
    const belumList = Object.entries(belumPerBahan);
    if (belumList.length) peringatan.push(`Nilai nutrisi belum terverifikasi dipakai dari: ${belumList.map(([nb, k]) => `${nb} (${k.join(', ')})`).join('; ')}.`);

    const biayaAf = jumlahKg > 0 ? totalBiaya / jumlahKg : 0;
    return {
        basis, jumlah_kg: jumlahKg, total_persen: r4(total), bk_ransum: rn(bkRansum), bahan, nutrisi,
        biaya: { per_kg_af: r4(biayaAf), per_kg_bk: bkRansum == null ? null : r4(bkRansum > 0 ? biayaAf / (bkRansum / 100) : 0), per_kg_basis: r4(biayaBasis), total: r4(totalBiaya) },
        memenuhi: memenuhi && Math.abs(total - 100) <= 1e-4,
        peringatan: [...new Set(peringatan)],
    };
}

export const fmt = (v, d = 4) => (v == null || v === '' || Number.isNaN(Number(v))) ? '—'
    : Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
export const rp = (v, d = 2) => v == null ? '—' : 'Rp ' + fmt(v, d);
