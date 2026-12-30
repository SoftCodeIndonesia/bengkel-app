<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReceivablePayableSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected $receivables;
    protected $payables;

    public function __construct($receivables, $payables)
    {
        $this->receivables = $receivables;
        $this->payables = $payables;
    }

    public function array(): array
    {
        $rows = [];
        $today = Carbon::today()->format('Y-m-d');

        foreach ($this->receivables as $invoice) {
            $total = (float) $invoice->total;
            $paid = (float) $invoice->paid_amount;
            $remaining = max(0.0, round($total - $paid, 2));
            $dueDate = $invoice->effective_due_date ?? ($invoice->due_date ? $invoice->due_date->format('Y-m-d') : null);
            $isOverdue = isset($invoice->is_overdue)
                ? (bool) $invoice->is_overdue
                : ($dueDate && $dueDate < $today);

            $rows[] = [
                'Piutang (AR)',
                $invoice->unique_id,
                $invoice->tipe === 'sales' ? 'SO' : 'WO',
                $invoice->customer_name ?? ($invoice->customer->name ?? '-'),
                $this->formatPaymentType($invoice->payment_type),
                $dueDate ? Carbon::parse($dueDate)->format('d-m-Y') : '-',
                round($total, 2),
                round($paid, 2),
                $remaining,
                $this->formatStatus($invoice->status),
                $isOverdue ? 'Jatuh Tempo (Overdue)' : 'Aktif',
            ];
        }

        foreach ($this->payables as $bill) {
            $total = (float) $bill->total;
            $paid = (float) $bill->paid_amount;
            $remaining = max(0.0, round($total - $paid, 2));
            $dueDate = $bill->effective_due_date ?? ($bill->due_date ? $bill->due_date->format('Y-m-d') : null);
            $isOverdue = isset($bill->is_overdue)
                ? (bool) $bill->is_overdue
                : ($dueDate && $dueDate < $today);

            $rows[] = [
                'Utang (AP)',
                $bill->bill_number,
                $bill->source_type === 'sublet' ? 'Sublet' : 'PO',
                $bill->supplier->name ?? '-',
                $this->formatPaymentType($bill->payment_type),
                $dueDate ? Carbon::parse($dueDate)->format('d-m-Y') : '-',
                round($total, 2),
                round($paid, 2),
                $remaining,
                $this->formatStatus($bill->status),
                $isOverdue ? 'Jatuh Tempo (Overdue)' : 'Aktif',
            ];
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Jenis',
            'No. Dokumen',
            'Sumber',
            'Pihak Terkait',
            'Tipe Bayar',
            'Jatuh Tempo',
            'Total',
            'Terbayar',
            'Sisa Tagihan',
            'Status',
            'Keterangan',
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
                'color' => ['rgb' => 'CFE2F3'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        if ($highestRow >= 1) {
            $sheet->getStyle('A1:' . $highestCol . $highestRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
        }

        if ($highestRow >= 2) {
            $sheet->getStyle('G2:I' . $highestRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('G2:I' . $highestRow)->getAlignment()->setHorizontal('right');
        }

        return [];
    }

    public function title(): string
    {
        return 'Piutang & Utang';
    }

    private function formatPaymentType(?string $type): string
    {
        return match ($type) {
            'tempo' => 'Tempo',
            'installment' => 'Bertahap',
            default => 'Cash',
        };
    }

    private function formatStatus(?string $status): string
    {
        return match ($status) {
            'paid' => 'Lunas',
            'partial' => 'Sebagian',
            default => 'Belum Lunas',
        };
    }
}
