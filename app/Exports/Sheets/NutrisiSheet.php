<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\WithCharts;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;

class NutrisiSheet extends BaseSheet implements WithCharts
{
    private int $jumlahBaris = 0;

    public function title(): string
    {
        return 'Nutrisi';
    }

    public function array(): array
    {
        $e = $this->eval();
        $rows = $this->header('Kandungan Nutrisi Ransum');
        $rows[] = ['Kode', 'Nutrisi', 'Satuan', 'Nilai (basis kebutuhan)', 'As-Fed', 'Bahan Kering', 'Total batch', 'Satuan total', 'Min', 'Maks', 'Status', 'Selisih', '% pemenuhan min'];
        foreach ($e['nutrisi'] ?? [] as $n) {
            $rows[] = [
                $n['kode'], $n['nama'], $n['satuan'], $n['nilai'], $n['nilai_af'], $n['nilai_bk'], $n['total'], $n['satuan_total'],
                $n['min'], $n['max'], $n['status'] ?? '-', $n['selisih'],
                $n['min'] && $n['nilai'] !== null ? round($n['nilai'] / $n['min'] * 100, 2) : null,
            ];
            $this->jumlahBaris++;
        }

        return $rows;
    }

    public function charts()
    {
        $this->array(); // pastikan jumlah baris terhitung
        $first = 4;
        $last = $first + $this->jumlahBaris / 2 - 1;
        if ($last < $first) {
            return [];
        }
        $label = [new DataSeriesValues('String', 'Nutrisi!$A$3', null, 1)];
        $cat = [new DataSeriesValues('String', "Nutrisi!\$A\${$first}:\$A\${$last}", null, $last - $first + 1)];
        $val = [new DataSeriesValues('Number', "Nutrisi!\$M\${$first}:\$M\${$last}", null, $last - $first + 1)];
        $series = new DataSeries(DataSeries::TYPE_BARCHART, DataSeries::GROUPING_CLUSTERED, [0], $label, $cat, $val);
        $series->setPlotDirection(DataSeries::DIRECTION_COL);
        $chart = new Chart('pemenuhan', new Title('% Pemenuhan kebutuhan minimum'), new Legend(Legend::POSITION_BOTTOM, null, false), new PlotArea(null, [$series]));
        $chart->setTopLeftPosition('O3');
        $chart->setBottomRightPosition('X22');

        return $chart;
    }
}
