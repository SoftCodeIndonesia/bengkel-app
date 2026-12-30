<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SubletProfitSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected $sublets;

    public function __construct($sublets)
    {
        $this->sublets = $sublets;
    }

    public function array(): array
    {
        $rows = [];
        $totalVendor = 0.0;
        $totalSelling = 0.0;
        $totalProfit = 0.0;

        foreach ($this->sublets as $sublet) {
            $vendorTotal = (float) $sublet->vendor_total;
            $sellingPrice = (float) $sublet->selling_price;
            $profit = (float) $sublet->profit;

            $totalVendor += $vendorTotal;
            $totalSelling += $sellingPrice;
            $totalProfit += $profit;

            $rows[] = [
                $sublet->jobOrder->unique_id ?? '-',
                $sublet->jobOrder && $sublet->jobOrder->service_at
                    ? $sublet->jobOrder->service_at->format('d-m-Y')
                    : '-',
                $sublet->supplier->name ?? '-',
                $sublet->service_name,
                (float) $sublet->quantity,
                round($vendorTotal, 2),
                round($sellingPrice, 2),
                round($profit, 2),
                ucfirst((string) $sublet->status),
            ];
        }

        $rows[] = [
            'TOTAL',
            '',
            '',
            '',
            '',
            round($totalVendor, 2),
            round($totalSelling, 2),
            round($totalProfit, 2),
            '',
        ];

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No. WO',
            'Tanggal WO',
            'Vendor Sublet',
            'Jasa Sublet',
            'Qty',
            'Modal Vendor',
            'Harga Jual',
            'Profit Bengkel',
            'Status',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow = $sheet->getHighestRow();
        $highestCol = $sheet->getHighestColumn();

        $sheet->getStyle('A1:' . $highestCol . '1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'FFF2CC'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        $sheet->getStyle('A1:' . $highestCol . $highestRow)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getStyle('F2:H' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('F2:H' . $highestRow)->getAlignment()->setHorizontal('right');
        $sheet->getStyle('A' . $highestRow . ':' . $highestCol . $highestRow)->applyFromArray([
            'font' => ['bold' => true],
        ]);

        return [];
    }

    public function title(): string
    {
        return 'Keuntungan Sublet';
    }
}
