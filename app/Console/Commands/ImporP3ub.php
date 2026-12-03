<?php

namespace App\Console\Commands;

use App\Services\Impor\P3ubImporter;
use Illuminate\Console\Command;

class ImporP3ub extends Command
{
    protected $signature = 'p3ub:impor
        {file : Path workbook P3UB (.xlsm/.xlsx)}
        {--json= : Tulis hasil baca ke file JSON (mis. database/data/p3ub.json)}
        {--tanpa-db : Hanya baca & tampilkan ringkasan, tidak menyimpan ke database}';

    protected $description = 'Impor bahan pakan (sheet B) dan kebutuhan unggas (sheet A) dari workbook P3UB';

    public function handle(P3ubImporter $importer): int
    {
        $data = $importer->bacaWorkbook($this->argument('file'));

        $this->info(count($data['bahan']).' bahan pakan, '.count($data['kebutuhan']).' jenis/periode unggas terbaca.');
        foreach ($data['catatan'] as $c) {
            $this->warn('• '.$c);
        }

        if ($json = $this->option('json')) {
            file_put_contents($json, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)."\n");
            $this->info("JSON ditulis: {$json}");
        }

        if (! $this->option('tanpa-db')) {
            $hasil = $importer->simpan($data);
            $this->info("Tersimpan: {$hasil['bahan']} bahan, {$hasil['fase']} fase kebutuhan (referensi P3UB, belum terverifikasi).");
        }

        return self::SUCCESS;
    }
}
