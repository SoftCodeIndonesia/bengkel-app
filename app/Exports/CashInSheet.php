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

class CashInSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected $cashInRows;

    public function __construct($cashInRows)
    {
        $this->cashInRows = $cashInRows;
    }

    public function array(): array
    {
        $rows = [];
        $total = 0.0;

        foreach ($this->cashInRows as $tx) {
            $invoice = $tx->reference;
            $sourceLabel = match ($invoice->tipe ?? null) {
                'services' => 'WO',
                'sales' => 'SO',
                default => '-',
            };

            $amount = (float) $tx->amount;
            $total += $amount;

            $rows[] = [
                $tx->transaction_number,
                $tx->transaction_date ? $tx->transaction_date->format('d-m-Y') : '',
                $invoice->unique_id ?? '-',
                $sourceLabel,
                $tx->paymentTerm->name ?? '-',
                $invoice->customer_name ?? ($invoice->customer->name ?? '-'),
                $this->formatPaymentMethod($tx->payment_method),
                $amount,
            ];
        }

        $rows[] = [
            'TOTAL',
            '',
            '',
            '',
            '',
            '',
            '',
            round($total, 2),
        ];

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No. Transaksi',
            'Tanggal',
            'No. Invoice',
            'Sumber',
            'Tahapan Termin',
            'Pelanggan',
            'Metode',
            'Nominal',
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
                'color' => ['rgb' => 'D9EAD3'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        $sheet->getStyle('A1:' . $highestCol . $highestRow)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getStyle('H2:H' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('H2:H' . $highestRow)->getAlignment()->setHorizontal('right');
        $sheet->getStyle('A' . $highestRow . ':' . $highestCol . $highestRow)->applyFromArray([
            'font' => ['bold' => true],
        ]);

        return [];
    }

    public function title(): string
    {
        return 'Cash IN';
    }

    private function formatPaymentMethod(?string $method): string
    {
        return match ($method) {
            'cash' => 'Tunai',
            'bank_transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            default => 'Lainnya',
        };
    }
}
