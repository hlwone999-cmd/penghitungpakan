<?php

namespace App\Exports\Sheets;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NutrisiSheet implements FromArray, ShouldAutoSize, WithCharts, WithHeadings, WithStyles, WithTitle
{
    private int $n = 0;

    public function __construct(private Formulasi $f) {}

    public function title(): string
    {
        return 'Nutrisi';
    }

    public function headings(): array
    {
        return ['Kode', 'Nutrisi', 'Satuan', 'Nilai (basis '.$this->f->basis.')', 'Nilai BK', 'Nilai As-Fed', 'Kebutuhan min', 'Kebutuhan maks', 'Surplus thd min', 'Slack thd maks', '% Pemenuhan', 'Status', 'Data lengkap'];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->f->hasil['nutrisi'] as $n) {
            $rows[] = [$n['kode'], $n['nama'], $n['satuan'], $n['nilai'], $n['nilai_bk'], $n['nilai_af'], $n['min'], $n['max'], $n['surplus'], $n['slack'],
                $n['pemenuhan'], match ($n['status']) { 'ok' => 'Memenuhi', 'kurang' => 'Kurang', 'lebih' => 'Berlebih', default => '-' }, $n['data_lengkap'] ? 'Ya' : 'Tidak'];
        }
        $this->n = count($rows);

        return $rows;
    }

    public function charts()
    {
        $n = count($this->f->hasil['nutrisi']);
        $labels = [new DataSeriesValues('String', "'Nutrisi'!\$B\$2:\$B\$".($n + 1), null, $n)];
        $values = [new DataSeriesValues('Number', "'Nutrisi'!\$K\$2:\$K\$".($n + 1), null, $n)];
        $names = [new DataSeriesValues('String', "'Nutrisi'!\$K\$1", null, 1)];
        $series = new DataSeries(DataSeries::TYPE_BARCHART, DataSeries::GROUPING_CLUSTERED, range(0, 0), $names, $labels, $values);
        $series->setPlotDirection(DataSeries::DIRECTION_BAR);
        $chart = new Chart('pemenuhan', new Title('Pemenuhan kebutuhan nutrisi (%)'), new Legend(Legend::POSITION_BOTTOM, null, false), new PlotArea(null, [$series]));
        $chart->setTopLeftPosition('A'.($n + 4));
        $chart->setBottomRightPosition('H'.($n + 26));

        return $chart;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('D:K')->getNumberFormat()->setFormatCode('#,##0.0000');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']]]];
    }
}
