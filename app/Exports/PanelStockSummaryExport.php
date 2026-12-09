<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PanelStockSummaryExport implements FromCollection, WithStyles, WithColumnWidths, WithEvents
{
    protected Collection $rows;
    protected ?string $startDate;
    protected ?string $endDate;

    public function __construct(Collection $rows, ?string $startDate = null, ?string $endDate = null)
    {
        $this->rows = $rows->values();
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection(): Collection
    {
        return collect();
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 30,
            'C' => 14,
            'D' => 14,
            'E' => 14,
            'F' => 14,
            'G' => 16,
            'H' => 16,
            'I' => 15,
            'J' => 15,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            'A' => ['font' => ['name' => 'Arial']],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $rowCount = $this->rows->count();
                $startRow = 4;
                $lastDataRow = $startRow + max($rowCount - 1, 0);
                $totalRow = $rowCount > 0 ? $startRow + $rowCount : $startRow;

                $sheet->getStyle("A1:J{$totalRow}")->getFont()->setName('Arial')->setSize(10);

                // Row 1: Title
                $title = 'Panel Stock Summary Report';
                if (!empty($this->startDate) || !empty($this->endDate)) {
                    $from = !empty($this->startDate) ? date('d-m-Y', strtotime($this->startDate)) : 'Start';
                    $to = !empty($this->endDate) ? date('d-m-Y', strtotime($this->endDate)) : 'Today';
                    $title .= " ({$from} to {$to})";
                }
                $sheet->mergeCells('A1:J1');
                $sheet->setCellValue('A1', $title);
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->setName('Arial');
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8E8DC');
                $sheet->getRowDimension(1)->setRowHeight(22);

                // Row 2 & 3: Grouped Headers
                $sheet->mergeCells('A2:A3');
                $sheet->setCellValue('A2', '#');
                $sheet->mergeCells('B2:B3');
                $sheet->setCellValue('B2', 'Panel');

                $sheet->mergeCells('C2:D2');
                $sheet->setCellValue('C2', 'Goods Receipt');
                $sheet->mergeCells('E2:F2');
                $sheet->setCellValue('E2', 'Goods Issue');
                $sheet->mergeCells('G2:H2');
                $sheet->setCellValue('G2', 'Return / Adjustment');
                $sheet->mergeCells('I2:J2');
                $sheet->setCellValue('I2', 'Available Stock');

                $subHeaders = [
                    'C3' => 'Qty',
                    'D3' => 'Kw',
                    'E3' => 'Qty',
                    'F3' => 'Kw',
                    'G3' => 'Qty',
                    'H3' => 'Kw',
                    'I3' => 'Qty',
                    'J3' => 'Kw',
                ];
                foreach ($subHeaders as $cell => $label) {
                    $sheet->setCellValue($cell, $label);
                }

                $headerStyle = $sheet->getStyle('A2:J2');
                $headerStyle->getFont()->setBold(true)->setName('Arial');
                $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDCE6F1');
                $sheet->getRowDimension(2)->setRowHeight(20);

                $subStyle = $sheet->getStyle('A3:J3');
                $subStyle->getFont()->setBold(true)->setName('Arial');
                $subStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $subStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEAF1F8');
                $sheet->getRowDimension(3)->setRowHeight(18);

                if ($rowCount > 0) {
                    foreach ($this->rows as $index => $row) {
                        $r = $startRow + $index;
                        $sheet->setCellValue("A{$r}", $index + 1);
                        $sheet->setCellValue("B{$r}", $row['panel']);
                        $sheet->setCellValue("C{$r}", (float) $row['receipt_qty']);
                        $sheet->setCellValue("D{$r}", (float) $row['receipt_kw']);
                        $sheet->setCellValue("E{$r}", (float) $row['issue_qty']);
                        $sheet->setCellValue("F{$r}", (float) $row['issue_kw']);
                        $sheet->setCellValue("G{$r}", (float) $row['return_adj_qty']);
                        $sheet->setCellValue("H{$r}", (float) $row['return_adj_kw']);
                        $sheet->setCellValue("I{$r}", (float) $row['stock_qty']);
                        $sheet->setCellValue("J{$r}", (float) $row['stock_kw']);

                        $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle("C{$r}:J{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // Total Row
                    $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
                    $sheet->setCellValue("A{$totalRow}", 'TOTAL');
                    foreach (['C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'] as $col) {
                        $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}{$startRow}:{$col}{$lastDataRow})");
                    }

                    $totStyle = $sheet->getStyle("A{$totalRow}:J{$totalRow}");
                    $totStyle->getFont()->setBold(true)->setName('Arial');
                    $totStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDCE6F1');
                    $sheet->getStyle("A{$totalRow}:B{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("C{$totalRow}:J{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                } else {
                    $sheet->mergeCells("A{$startRow}:J{$startRow}");
                    $sheet->setCellValue("A{$startRow}", 'No panel stock data found.');
                    $sheet->getStyle("A{$startRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                }

                $sheet->getStyle("A1:J{$totalRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
