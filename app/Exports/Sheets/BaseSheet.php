<?php

namespace App\Exports\Sheets;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

abstract class BaseSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(protected Formulasi $f) {}

    protected function eval(): array
    {
        return $this->f->hasil_data['evaluasi'] ?? [];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'size' => 13]], 3 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']]]];
    }

    protected function header(string $judul): array
    {
        return [[$judul.' — '.$this->f->nama], ['Dicetak: '.now()->format('d-m-Y H:i:s').' | Metode: '.$this->f->metodeLabel().' | Status: '.$this->f->statusLabel()]];
    }
}
