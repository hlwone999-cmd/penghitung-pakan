<?php

namespace App\Exports;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FormulasiExport implements WithMultipleSheets
{
    public function __construct(private Formulasi $f) {}

    public function sheets(): array
    {
        return [
            new Sheets\RingkasanSheet($this->f),
            new Sheets\KomposisiSheet($this->f),
            new Sheets\NutrisiSheet($this->f),
            new Sheets\KendalaSheet($this->f),
            new Sheets\ReferensiSheet($this->f),
        ];
    }
}
