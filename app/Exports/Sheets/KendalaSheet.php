<?php

namespace App\Exports\Sheets;

class KendalaSheet extends BaseSheet
{
    public function title(): string
    {
        return 'Kendala LP';
    }

    public function array(): array
    {
        $rows = $this->header('Analisis Kendala (slack / surplus)');
        $rows[] = ['Kendala', 'Jenis', 'Batas', 'Nilai', 'Satuan', 'Slack/Surplus', 'Nilai selisih', 'Aktif (binding)'];
        foreach ($this->f->hasil_data['kendala'] ?? [] as $k) {
            $rows[] = [$k['kendala'], $k['jenis'], $k['batas'], $k['nilai'], $k['satuan'], $k['label_selisih'], $k['selisih'], $k['aktif'] ? 'Ya' : 'Tidak'];
        }
        if (count($rows) === 3) {
            $rows[] = ['Tidak ada data kendala (formulasi Trial and Error).'];
        }

        return $rows;
    }
}
