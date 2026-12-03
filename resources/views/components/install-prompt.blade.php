{{-- Pop-up "Pasang aplikasi" (PWA). Logika: resources/js/pwa.js --}}
<div x-data="pasangAplikasi" x-cloak @keydown.escape.window="buka && tutup()">
    {{-- Latar gelap hanya di HP/tablet --}}
    <div x-show="buka" x-transition.opacity class="fixed inset-0 z-[60] bg-ink-950/50 sm:hidden" @click="tutup()"></div>

    <div x-show="buka" role="dialog" aria-modal="true" aria-labelledby="pasang-judul"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full sm:translate-y-6 sm:opacity-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="translate-y-full sm:translate-y-6 sm:opacity-0"
         class="fixed inset-x-0 bottom-0 z-[61] rounded-t-3xl bg-white px-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] pt-3 shadow-2xl sm:inset-x-auto sm:bottom-6 sm:right-6 sm:w-[25rem] sm:rounded-3xl sm:p-5 sm:ring-1 sm:ring-ink-900/10">
        <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink-100 sm:hidden"></div>

        <div class="flex items-start gap-4">
            {{-- Ikon aplikasi --}}
            <div class="tex-dark grid h-16 w-16 shrink-0 place-content-center gap-1 rounded-2xl bg-ink-900 p-3 shadow-lg">
                <span class="block h-2.5 w-10 rounded-sm bg-sun-400"></span>
                <span class="block h-2.5 w-7 rounded-sm bg-leaf-600"></span>
                <span class="block h-2.5 w-4 rounded-sm bg-sea-400"></span>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="pasang-judul" class="font-display text-2xl uppercase leading-none text-ink-900">Pasang aplikasi</h2>
                <p class="mt-1.5 text-sm text-ink-600">Buka <b class="text-ink-900">FeedFormulation</b> langsung dari layar utama — layar penuh, lebih cepat, seperti aplikasi biasa.</p>
            </div>
            <button type="button" @click="tutup()" class="-mr-1 -mt-1 grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink-400 hover:bg-paper hover:text-ink-900" aria-label="Tutup">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        {{-- Android / Chrome / Edge: dialog instalasi bawaan --}}
        <template x-if="bisaPrompt">
            <div class="mt-5 grid grid-cols-[auto_1fr] gap-2">
                <button type="button" class="btn-ghost btn-lg" @click="tutup()">Nanti</button>
                <button type="button" class="btn-primary btn-lg" @click="pasang()">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0l-4.5-4.5M12 15l4.5-4.5M5 19h14"/></svg>
                    Pasang sekarang
                </button>
            </div>
        </template>

        {{-- iPhone / iPad: panduan manual --}}
        <template x-if="!bisaPrompt && os === 'ios'">
            <div class="mt-5">
                <ol class="space-y-2.5 text-sm text-ink-800">
                    <li class="flex items-center gap-3 rounded-xl bg-paper px-3 py-2.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink-900 font-mono text-xs font-bold text-sun-400">1</span>
                        <span>Ketuk tombol <b>Bagikan</b>
                            <svg viewBox="0 0 24 24" class="-mt-1 inline h-5 w-5 text-sea-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 7l4-4 4 4M6 11H5a1 1 0 00-1 1v8a1 1 0 001 1h14a1 1 0 001-1v-8a1 1 0 00-1-1h-1"/></svg>
                            <span x-text="safari ? 'di bilah bawah Safari' : 'di menu browser'"></span></span>
                    </li>
                    <li class="flex items-center gap-3 rounded-xl bg-paper px-3 py-2.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink-900 font-mono text-xs font-bold text-sun-400">2</span>
                        <span>Gulir lalu pilih <b>Tambah ke Layar Utama</b>
                            <svg viewBox="0 0 24 24" class="-mt-1 inline h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8v8M8 12h8"/></svg></span>
                    </li>
                    <li class="flex items-center gap-3 rounded-xl bg-paper px-3 py-2.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink-900 font-mono text-xs font-bold text-sun-400">3</span>
                        <span>Ketuk <b>Tambah</b> di pojok kanan atas</span>
                    </li>
                </ol>
                <button type="button" class="btn-primary btn-lg mt-4 w-full" @click="tutup()">Mengerti</button>
            </div>
        </template>

        {{-- Android tanpa dialog bawaan (mis. Samsung Internet, Firefox) / browser lain --}}
        <template x-if="!bisaPrompt && os !== 'ios'">
            <div class="mt-5">
                <ol class="space-y-2.5 text-sm text-ink-800">
                    <li class="flex items-center gap-3 rounded-xl bg-paper px-3 py-2.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink-900 font-mono text-xs font-bold text-sun-400">1</span>
                        <span>Buka <b>menu browser</b> (ikon <b class="font-mono">⋮</b> atau <b class="font-mono">≡</b>)</span>
                    </li>
                    <li class="flex items-center gap-3 rounded-xl bg-paper px-3 py-2.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink-900 font-mono text-xs font-bold text-sun-400">2</span>
                        <span>Pilih <b>Instal aplikasi</b> atau <b>Tambahkan ke layar utama</b></span>
                    </li>
                </ol>
                <button type="button" class="btn-primary btn-lg mt-4 w-full" @click="tutup()">Mengerti</button>
            </div>
        </template>
    </div>
</div>
