/**
 * PWA: pendaftaran service worker + pop-up "Pasang aplikasi".
 *
 * - Android / Chrome / Edge (desktop juga): memakai event `beforeinstallprompt`
 *   sehingga tombol "Pasang" langsung memunculkan dialog instalasi bawaan browser.
 * - iPhone / iPad (Safari): Apple tidak menyediakan dialog instalasi, jadi pop-up
 *   menampilkan langkah "Bagikan → Tambah ke Layar Utama".
 * - Jika sudah terpasang (mode standalone) pop-up tidak pernah muncul.
 */

const KUNCI_TUTUP = 'ff-pasang-ditutup';
const JEDA_TAMPIL_ULANG = 3 * 24 * 60 * 60 * 1000; // 3 hari

let promptTertunda = null;

// Tangkap secepat mungkin — event ini bisa muncul sebelum Alpine siap.
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    promptTertunda = e;
    window.dispatchEvent(new CustomEvent('ff-bisa-pasang'));
});

window.addEventListener('appinstalled', () => {
    promptTertunda = null;
    simpan(KUNCI_TUTUP, String(Date.now() + 365 * 24 * 60 * 60 * 1000));
    window.dispatchEvent(new CustomEvent('ff-terpasang'));
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
}

function baca(k) {
    try { return localStorage.getItem(k); } catch { return null; }
}
function simpan(k, v) {
    try { localStorage.setItem(k, v); } catch { /* mode privat */ }
}

export function sudahTerpasang() {
    return window.matchMedia?.('(display-mode: standalone)').matches
        || window.matchMedia?.('(display-mode: fullscreen)').matches
        || window.navigator.standalone === true;
}

export function platform() {
    const ua = navigator.userAgent || '';
    const ios = /iphone|ipad|ipod/i.test(ua) || (/macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
    if (ios) return 'ios';
    if (/android/i.test(ua)) return 'android';
    return 'desktop';
}

export default function pasangAplikasi() {
    return {
        buka: false,
        os: platform(),
        bisaPrompt: !!promptTertunda,
        terpasang: sudahTerpasang(),
        safari: /safari/i.test(navigator.userAgent) && !/crios|fxios|edgios/i.test(navigator.userAgent),

        init() {
            if (this.terpasang) return;
            window.addEventListener('ff-bisa-pasang', () => {
                this.bisaPrompt = true;
                this.jadwalkan();
            });
            window.addEventListener('ff-terpasang', () => { this.terpasang = true; this.buka = false; });
            // Tombol "Pasang aplikasi" di menu/halaman depan
            window.addEventListener('pasang-aplikasi', () => { this.buka = true; });
            this.jadwalkan();
        },

        /** Tampilkan otomatis sekali, kecuali baru saja ditutup. */
        jadwalkan() {
            if (this._dijadwalkan || this.terpasang) return;
            const ditutup = Number(baca(KUNCI_TUTUP) || 0);
            if (ditutup && Date.now() - ditutup < JEDA_TAMPIL_ULANG) return;
            // Desktop hanya bila browser mendukung instalasi; HP selalu (iOS perlu panduan).
            if (this.os === 'desktop' && !this.bisaPrompt) return;
            this._dijadwalkan = true;
            setTimeout(() => { if (!this.terpasang) this.buka = true; }, 1800);
        },

        async pasang() {
            if (!promptTertunda) return;
            promptTertunda.prompt();
            const { outcome } = await promptTertunda.userChoice.catch(() => ({ outcome: 'dismissed' }));
            promptTertunda = null;
            this.bisaPrompt = false;
            if (outcome === 'accepted') {
                this.buka = false;
            } else {
                this.tutup();
            }
        },

        tutup() {
            this.buka = false;
            simpan(KUNCI_TUTUP, String(Date.now()));
        },
    };
}
