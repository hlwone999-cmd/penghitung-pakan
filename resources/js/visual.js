// Identitas visual bahan pakan: warna per kategori + monogram 2 huruf.
// Disamakan dengan App\Support\Visual (PHP) agar tampilan server & klien konsisten.
export const PALET = {
    hijauan: ['#3f7f2c', '#5c9a3a', '#2f6a2a', '#78a94a'],
    energi: ['#f2c230', '#c98d36', '#f3df9b', '#e0ad14', '#a8742a', '#ead27a'],
    protein: ['#1f5582', '#79acd6', '#2a6699', '#9cc3e2', '#174366', '#5b93c4'],
    mineral: ['#b8bec3', '#6b7680', '#8f99a1', '#d3d7da'],
    asam_amino: ['#7a4fa3', '#a585c7', '#5d3a82'],
    tambahan: ['#4b5560', '#9aa3aa', '#343c44'],
};

const KATEGORI_NAMA = { 'sumber hijauan': 'hijauan', 'sumber energi': 'energi', 'sumber protein': 'protein', 'sumber mineral': 'mineral', 'asam amino sintetis': 'asam_amino' };

export function kodeKategori(k) {
    if (!k) return 'tambahan';
    if (PALET[k]) return k;
    return KATEGORI_NAMA[String(k).toLowerCase()] ?? 'tambahan';
}

export function warna(kategori, idx = 0) {
    const p = PALET[kodeKategori(kategori)];
    return p[((idx % p.length) + p.length) % p.length];
}

export function terang(hex) {
    const n = parseInt(hex.slice(1), 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    return 0.299 * r + 0.587 * g + 0.114 * b > 165;
}

export function monogram(nama) {
    const bersih = String(nama || '?').replace(/\(.*?\)/g, ' ').replace(/[^\p{L}\p{N}\s-]/gu, ' ').trim();
    const kata = bersih.split(/[\s-]+/).filter(Boolean);
    if (kata.length >= 2) return (kata[0][0] + kata[1][0]).toUpperCase();
    return (kata[0] || '?').slice(0, 2).toUpperCase();
}

/** Peta id bahan → {bg, fg, mono} dengan variasi warna per urutan dalam kategori. */
export function petaVisual(list) {
    const hit = {};
    const out = {};
    for (const b of list) {
        const k = kodeKategori(b.kategori);
        const i = hit[k] = (hit[k] ?? -1) + 1;
        const bg = warna(k, i);
        out[b.id] = { bg, fg: terang(bg) ? '#12212c' : '#ffffff', mono: monogram(b.nama), kategori: k };
    }
    return out;
}
