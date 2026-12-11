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

class PanelStockReportExport implements FromCollection, WithStyles, WithColumnWidths, WithEvents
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
            'C' => 12,
            'D' => 12,
            'E' => 12,
            'F' => 12,
            'G' => 12,
            'H' => 12,
            'I' => 14,
            'J' => 14,
            'K' => 12,
            'L' => 12,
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

                $sheet->getStyle("A1:L{$totalRow}")->getFont()->setName('Arial')->setSize(10);

                $title = 'Panel Stock Report';
                if (!empty($this->startDate) || !empty($this->endDate)) {
                    $from = !empty($this->startDate) ? date('d-m-Y', strtotime($this->startDate)) : 'Start';
                    $to = !empty($this->endDate) ? date('d-m-Y', strtotime($this->endDate)) : 'Today';
                    $title .= " ({$from} to {$to})";
                }
                $sheet->mergeCells('A1:L1');
                $sheet->setCellValue('A1', $title);
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->setName('Arial');
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8E8DC');
                $sheet->getRowDimension(1)->setRowHeight(22);

                $sheet->mergeCells('A2:A3');
                $sheet->setCellValue('A2', '#');
                $sheet->mergeCells('B2:B3');
                $sheet->setCellValue('B2', 'Panel');
                $sheet->mergeCells('C2:D2');
                $sheet->setCellValue('C2', 'Opening');
                $sheet->mergeCells('E2:F2');
                $sheet->setCellValue('E2', 'Receipt');
                $sheet->mergeCells('G2:H2');
                $sheet->setCellValue('G2', 'Issue');
                $sheet->mergeCells('I2:J2');
                $sheet->setCellValue('I2', 'Return / Adj');
                $sheet->mergeCells('K2:L2');
                $sheet->setCellValue('K2', 'Closing');

                $subHeaders = ['C3' => 'Qty', 'D3' => 'Kw', 'E3' => 'Qty', 'F3' => 'Kw', 'G3' => 'Qty', 'H3' => 'Kw', 'I3' => 'Qty', 'J3' => 'Kw', 'K3' => 'Qty', 'L3' => 'Kw'];
                foreach ($subHeaders as $cell => $label) {
                    $sheet->setCellValue($cell, $label);
                }

                $headerStyle = $sheet->getStyle('A2:L2');
                $headerStyle->getFont()->setBold(true)->setName('Arial');
                $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDCE6F1');
                $sheet->getRowDimension(2)->setRowHeight(20);

                $subStyle = $sheet->getStyle('A3:L3');
                $subStyle->getFont()->setBold(true)->setName('Arial');
                $subStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $subStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEAF1F8');
                $sheet->getRowDimension(3)->setRowHeight(18);

                if ($rowCount > 0) {
                    foreach ($this->rows as $index => $row) {
                        $r = $startRow + $index;
                        $watt = (float) ($row['watt'] ?? 0);
                        $opening = (float) ($row['opening'] ?? 0);
                        $receipt = (float) ($row['receipt'] ?? 0);
                        $issue = (float) ($row['issue'] ?? 0);
                        $returnAdj = (float) ($row['return_adj'] ?? 0);
                        $closing = (float) ($row['closing'] ?? 0);
                        $sheet->setCellValue("A{$r}", $index + 1);
                        $sheet->setCellValue("B{$r}", $row['name'] ?? '');
                        $sheet->setCellValue("C{$r}", $opening);
                        $sheet->setCellValue("D{$r}", round(($opening * $watt) / 1000, 2));
                        $sheet->setCellValue("E{$r}", $receipt);
                        $sheet->setCellValue("F{$r}", round(($receipt * $watt) / 1000, 2));
                        $sheet->setCellValue("G{$r}", $issue);
                        $sheet->setCellValue("H{$r}", round(($issue * $watt) / 1000, 2));
                        $sheet->setCellValue("I{$r}", $returnAdj);
                        $sheet->setCellValue("J{$r}", round(($returnAdj * $watt) / 1000, 2));
                        $sheet->setCellValue("K{$r}", $closing);
                        $sheet->setCellValue("L{$r}", round(($closing * $watt) / 1000, 2));

                        $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle("C{$r}:L{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
                    $sheet->setCellValue("A{$totalRow}", 'TOTAL');
                    foreach (['C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'] as $col) {
                        $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}{$startRow}:{$col}{$lastDataRow})");
                    }
                    $totStyle = $sheet->getStyle("A{$totalRow}:L{$totalRow}");
                    $totStyle->getFont()->setBold(true)->setName('Arial');
                    $totStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDCE6F1');
                    $sheet->getStyle("A{$totalRow}:B{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("C{$totalRow}:L{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                } else {
                    $sheet->mergeCells("A{$startRow}:L{$startRow}");
                    $sheet->setCellValue("A{$startRow}", 'No panel stock data found.');
                    $sheet->getStyle("A{$startRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                }

                $sheet->getStyle("A1:L{$totalRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}