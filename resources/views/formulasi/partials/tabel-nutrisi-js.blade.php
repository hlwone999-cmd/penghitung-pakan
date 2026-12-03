<div class="overflow-x-auto">
    <table class="table-std">
        <thead><tr>
            <th>Nutrisi</th><th class="num" x-text="'Nilai (' + basis + ')'"></th><th class="num">As-Fed</th><th class="num">Bahan Kering</th>
            <th class="num">Total batch</th><th class="num">Min</th><th class="num">Maks</th><th>Status</th>
        </tr></thead>
        <tbody>
        <template x-for="n in {{ $src }}.nutrisi" :key="n.kode">
            <tr>
                <td><span class="font-semibold" x-text="n.kode"></span> <span class="text-xs text-stone-500" x-text="n.nama + ' (' + n.satuan + ')'"></span> <span x-show="!n.lengkap" class="text-amber-600" :title="'Tidak tersedia: ' + n.tidak_tersedia.join(', ')">*</span></td>
                <td class="num font-semibold" x-text="fmt(n.nilai)"></td>
                <td class="num" x-text="fmt(n.nilai_af)"></td>
                <td class="num" x-text="fmt(n.nilai_bk)"></td>
                <td class="num text-stone-500" x-text="fmt(n.total) + ' ' + n.satuan_total"></td>
                <td class="num" x-text="fmt(n.min, 2)"></td>
                <td class="num" x-text="fmt(n.max, 2)"></td>
                <td>
                    <span x-show="n.status==='ok'" class="badge-green">✓ terpenuhi</span>
                    <span x-show="n.status==='kurang'" class="badge-red" x-text="'kurang ' + fmt(Math.abs(n.selisih))"></span>
                    <span x-show="n.status==='lebih'" class="badge-amber" x-text="'lebih ' + fmt(Math.abs(n.selisih))"></span>
                </td>
            </tr>
        </template>
        </tbody>
    </table>
</div>
