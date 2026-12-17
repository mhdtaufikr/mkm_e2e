<?php

namespace App\Exports;

use App\Models\MstBom;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MstBomsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, WithEvents, WithTitle
{
    private $template;

    public function __construct(bool $template = false)
    {
        $this->template = $template;
    }

    public function collection()
    {
        if ($this->template) {
            return collect();
        }

        return MstBom::query()
            ->select('dest', 'model', 'bq', 'raw_material', 'after_press', 'after_welding')
            ->orderBy('dest')
            ->orderBy('model')
            ->orderBy('raw_material')
            ->get();
    }

    public function map($bom): array
    {
        return [
            (string) $bom->dest,
            (string) $bom->model,
            (int) $bom->bq,
            (string) $bom->raw_material,
            (string) $bom->after_press,
            (string) $bom->after_welding,
        ];
    }

    public function headings(): array
    {
        return [
            'Destination',
            'Model',
            'BQ',
            'Raw Material',
            'After Press',
            'After Welding',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F4C5C']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => '0',
            'D' => NumberFormat::FORMAT_TEXT,
            'E' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestRow());

                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:F'.$lastRow);
                $sheet->getRowDimension(1)->setRowHeight(24);
                if ($lastRow > 1) {
                    foreach (range(2, $lastRow) as $row) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                    }
                }

                foreach (['A' => 18, 'B' => 16, 'C' => 10, 'D' => 22, 'E' => 22, 'F' => 22] as $column => $width) {
                    $sheet->getColumnDimension($column)->setWidth($width);
                }

                if ($lastRow > 1) {
                    $sheet->getStyle('A2:F'.$lastRow)->applyFromArray([
                        'font' => ['name' => 'Arial', 'size' => 10, 'color' => ['rgb' => '1E293B']],
                        'alignment' => ['vertical' => 'center'],
                        'borders' => [
                            'bottom' => ['borderStyle' => 'hair', 'color' => ['rgb' => 'E2E8F0']],
                        ],
                    ]);
                }

                $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
                $sheet->getPageMargins()->setTop(0.5)->setRight(0.35)->setBottom(0.5)->setLeft(0.35);
            },
        ];
    }

    public function title(): string
    {
        return $this->template ? 'BOM Import' : 'Master BOM';
    }
}
