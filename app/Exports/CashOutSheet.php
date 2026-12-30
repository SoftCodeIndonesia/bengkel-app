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

class CashOutSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected $cashOutRows;

    public function __construct($cashOutRows)
    {
        $this->cashOutRows = $cashOutRows;
    }

    public function array(): array
    {
        $rows = [];
        $total = 0.0;

        foreach ($this->cashOutRows as $tx) {
            $bill = $tx->reference_type === 'bill' ? $tx->reference : null;

            if ($bill) {
                $jenis = $bill->source_type === 'sublet' ? 'Tagihan Sublet' : 'Tagihan PO';
                $referensi = $bill->bill_number;
                $supplier = $bill->supplier->name ?? '-';
            } else {
                $jenis = 'Operasional';
                $referensi = $tx->expenseCategory->name ?? 'Tanpa Kategori';
                $supplier = '-';
            }

            $amount = (float) $tx->amount;
            $total += $amount;

            $rows[] = [
                $tx->transaction_number,
                $tx->transaction_date ? $tx->transaction_date->format('d-m-Y') : '',
                $jenis,
                $referensi,
                $supplier,
                $tx->paymentTerm->name ?? '-',
                $this->formatPaymentMethod($tx->payment_method),
                $tx->description ?? '-',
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
            'Jenis',
            'Referensi / Kategori',
            'Supplier / Vendor',
            'Tahapan Termin',
            'Metode',
            'Keterangan',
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
                'color' => ['rgb' => 'F4CCCC'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        $sheet->getStyle('A1:' . $highestCol . $highestRow)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getStyle('I2:I' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('I2:I' . $highestRow)->getAlignment()->setHorizontal('right');
        $sheet->getStyle('A' . $highestRow . ':' . $highestCol . $highestRow)->applyFromArray([
            'font' => ['bold' => true],
        ]);

        return [];
    }

    public function title(): string
    {
        return 'Cash OUT';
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
