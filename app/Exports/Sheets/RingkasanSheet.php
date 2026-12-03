<?php

namespace App\Exports\Sheets;

class RingkasanSheet extends BaseSheet
{
    public function title(): string
    {
        return 'Ringkasan';
    }

    public function array(): array
    {
        $s = $this->f->snapshot_data;
        $e = $this->eval();

        return array_merge($this->header('Laporan Formulasi Ransum'), [
            ['Parameter', 'Nilai'],
            ['Nama formulasi', $this->f->nama],
            ['Penyusun', $this->f->user?->name],
            ['Tanggal formulasi', $this->f->created_at->format('d-m-Y H:i:s')],
            ['Ternak', $s['ternak']['nama']],
            ['Fase produksi', $s['fase']['nama_fase']],
            ['Basis kebutuhan', $s['basis'] === 'DM' ? 'Bahan kering (DM)' : 'As-fed (AF)'],
            ['Metode', $this->f->metodeLabel()],
            ['Solver', $this->f->hasil_data['solver'] ?? '-'],
            ['Status solusi', $this->f->statusLabel()],
            ['Ukuran batch (kg as-fed)', $e['jumlah_kg'] ?? null],
            ['BK ransum (% as-fed)', $e['bk_ransum'] ?? null],
            ['Biaya per kg as-fed (Rp)', $e['biaya']['per_kg_af'] ?? null],
            ['Biaya per kg BK (Rp)', $e['biaya']['per_kg_bk'] ?? null],
            ['Total biaya batch (Rp)', $e['biaya']['total'] ?? null],
            ['Snapshot dibuat', $s['dibuat_pada'] ?? null],
            ['Catatan', $this->f->catatan],
            [],
            ['Peringatan'],
            ...array_map(fn ($p) => [$p], $e['peringatan'] ?? []),
        ]);
    }
}
