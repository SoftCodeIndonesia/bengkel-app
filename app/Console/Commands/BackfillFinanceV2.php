<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillFinanceV2 extends Command
{
    protected $signature = 'finance:backfill-v2
        {--dry-run : Simulasi backfill tanpa menulis perubahan ke database}
        {--convert-purchase-status : Konversi status PO lama unpaid/paid menjadi received setelah rekonsiliasi lolos}';

    protected $description = 'Backfill idempoten data lama (supplier, invoice, purchase, expense) ke skema Finance V2';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $convertPurchaseStatus = (bool) $this->option('convert-purchase-status');

        $this->info($dryRun
            ? 'Menjalankan simulasi backfill Finance V2 (--dry-run)...'
            : 'Menjalankan backfill Finance V2...'
        );

        $stats = [
            'suppliers_updated' => 0,
            'invoices_paid_synced' => 0,
            'invoices_paid_tx_created' => 0,
            'invoices_paid_tx_amount' => 0.0,
            'invoices_unpaid_synced' => 0,
            'purchases_bills_created' => 0,
            'purchases_tx_created' => 0,
            'purchases_tx_amount' => 0.0,
            'expenses_tx_created' => 0,
            'expenses_tx_amount' => 0.0,
        ];

        $execute = function () use ($dryRun, &$stats) {
            // 1. Suppliers: default null/empty type -> sparepart
            $suppliersToUpdate = Supplier::whereNull('type')
                ->orWhere('type', '')
                ->get();
            $stats['suppliers_updated'] = $suppliersToUpdate->count();
            if (!$dryRun && $stats['suppliers_updated'] > 0) {
                Supplier::whereNull('type')
                    ->orWhere('type', '')
                    ->update(['type' => 'sparepart']);
            }

            // 2. Invoices: paid -> Cash IN + paid_amount = total; unpaid -> default payment_type cash
            $paidInvoices = Invoice::where('status', 'paid')->orderBy('id')->get();
            foreach ($paidInvoices as $invoice) {
                $total = (float) $invoice->total;
                $needsMetaUpdate = empty($invoice->payment_type) || abs((float) $invoice->paid_amount - $total) > 0.009;
                if ($needsMetaUpdate) {
                    $stats['invoices_paid_synced']++;
                    if (!$dryRun) {
                        $invoice->payment_type = $invoice->payment_type ?: 'cash';
                        $invoice->paid_amount = $total;
                        $invoice->save();
                    }
                }

                $legacyKey = "invoice:{$invoice->id}";
                $txExists = CashTransaction::withTrashed()
                    ->where('legacy_source', $legacyKey)
                    ->exists();

                if (!$txExists) {
                    $stats['invoices_paid_tx_created']++;
                    $stats['invoices_paid_tx_amount'] += $total;

                    if (!$dryRun) {
                        $txDate = $invoice->date
                            ? $invoice->date->format('Y-m-d')
                            : ($invoice->created_at ? $invoice->created_at->format('Y-m-d') : now()->format('Y-m-d'));

                        CashTransaction::create([
                            'type' => 'in',
                            'transaction_date' => $txDate,
                            'payment_method' => 'cash',
                            'amount' => $total,
                            'reference_type' => 'invoice',
                            'reference_id' => $invoice->id,
                            'description' => "Backfill pelunasan invoice {$invoice->unique_id}",
                            'legacy_source' => $legacyKey,
                        ]);
                    }
                }
            }

            $unpaidInvoices = Invoice::where('status', 'unpaid')->orderBy('id')->get();
            foreach ($unpaidInvoices as $invoice) {
                $needsMetaUpdate = empty($invoice->payment_type) || $invoice->paid_amount === null;
                if ($needsMetaUpdate) {
                    $stats['invoices_unpaid_synced']++;
                    if (!$dryRun) {
                        $invoice->payment_type = $invoice->payment_type ?: 'cash';
                        $invoice->paid_amount = $invoice->paid_amount ?? 0;
                        $invoice->save();
                    }
                }
            }

            // 3. Purchases: unpaid/paid -> Bill + BillItem; paid -> Cash OUT
            $legacyPurchases = Purchase::whereIn('status', ['unpaid', 'paid'])->orderBy('id')->get();
            foreach ($legacyPurchases as $purchase) {
                $total = (float) $purchase->total;
                $existingBillItem = BillItem::where('item_type', 'purchase')
                    ->where('item_id', $purchase->id)
                    ->whereHas('bill')
                    ->with('bill')
                    ->first();

                $bill = $existingBillItem?->bill;

                if (!$bill) {
                    $stats['purchases_bills_created']++;
                    if (!$dryRun) {
                        $bill = Bill::create([
                            'source_type' => 'purchase',
                            'supplier_id' => $purchase->supplier_id ?? 0,
                            'supplier_invoice_number' => $purchase->invoice_number,
                            'bill_date' => $purchase->purchase_date,
                            'payment_type' => 'cash',
                            'total' => $total,
                            'paid_amount' => $purchase->status === 'paid' ? $total : 0,
                            'status' => $purchase->status === 'paid' ? 'paid' : 'unpaid',
                            'notes' => 'Backfill dari PO ' . ($purchase->invoice_number ?: "#{$purchase->id}"),
                        ]);

                        BillItem::create([
                            'bill_id' => $bill->id,
                            'item_type' => 'purchase',
                            'item_id' => $purchase->id,
                            'description' => 'PO Sparepart ' . ($purchase->invoice_number ?: "#{$purchase->id}"),
                            'amount' => $total,
                        ]);
                    }
                }

                if ($purchase->status === 'paid') {
                    $legacyKey = "purchase:{$purchase->id}";
                    $txExists = CashTransaction::withTrashed()
                        ->where('legacy_source', $legacyKey)
                        ->exists();

                    if (!$txExists) {
                        $stats['purchases_tx_created']++;
                        $stats['purchases_tx_amount'] += $total;

                        if (!$dryRun && $bill) {
                            $txDate = $purchase->payment_date ?: $purchase->purchase_date;
                            CashTransaction::create([
                                'type' => 'out',
                                'transaction_date' => $txDate,
                                'payment_method' => 'cash',
                                'amount' => $total,
                                'reference_type' => 'bill',
                                'reference_id' => $bill->id,
                                'description' => 'Backfill pembayaran PO ' . ($purchase->invoice_number ?: "#{$purchase->id}"),
                                'legacy_source' => $legacyKey,
                            ]);

                            $bill->paid_amount = $total;
                            $bill->status = 'paid';
                            $bill->save();
                        }
                    }
                }
            }

            // 4. Expenses (non-deleted) -> Cash OUT without reference
            $expenses = Expense::orderBy('id')->get();
            foreach ($expenses as $expense) {
                $legacyKey = "expense:{$expense->id}";
                $txExists = CashTransaction::withTrashed()
                    ->where('legacy_source', $legacyKey)
                    ->exists();

                if (!$txExists) {
                    $amount = (float) $expense->amount;
                    $stats['expenses_tx_created']++;
                    $stats['expenses_tx_amount'] += $amount;

                    if (!$dryRun) {
                        $method = $this->mapPaymentMethod($expense->payment_method);
                        $txDate = $expense->date
                            ? $expense->date->format('Y-m-d')
                            : now()->format('Y-m-d');

                        CashTransaction::create([
                            'type' => 'out',
                            'transaction_date' => $txDate,
                            'payment_method' => $method,
                            'amount' => $amount,
                            'reference_type' => null,
                            'reference_id' => null,
                            'expense_category_id' => $expense->expense_category_id,
                            'description' => $expense->description ?: "Backfill pengeluaran #{$expense->id}",
                            'recorded_by' => $expense->recorded_by,
                            'legacy_source' => $legacyKey,
                        ]);
                    }
                }
            }
        };

        if ($dryRun) {
            $execute();
            $this->renderSummaryTable($stats, true);
            $this->info('Mode --dry-run selesai. Tidak ada data yang diubah.');
            return self::SUCCESS;
        }

        $reconciliationPassed = false;
        $reconciliationRows = [];
        $convertedCount = 0;

        try {
            DB::transaction(function () use ($execute, $convertPurchaseStatus, &$reconciliationPassed, &$reconciliationRows, &$convertedCount) {
                $execute();

                [$reconciliationPassed, $reconciliationRows] = $this->reconcile();

                if (!$reconciliationPassed) {
                    throw new \RuntimeException('RECONCILIATION_MISMATCH');
                }

                if ($convertPurchaseStatus) {
                    $convertedCount = Purchase::whereIn('status', ['unpaid', 'paid'])
                        ->update(['status' => 'received']);
                }
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== 'RECONCILIATION_MISMATCH') {
                throw $e;
            }
        }

        $this->renderSummaryTable($stats, false);
        $this->table(
            ['Sumber Rekonsiliasi', 'Total Lama', 'Total Cash Transaction', 'Selisih', 'Status'],
            $reconciliationRows
        );

        if (!$reconciliationPassed) {
            $this->error('Rekonsiliasi gagal. Perubahan dibatalkan (rollback).');
            return self::FAILURE;
        }

        $this->info('Rekonsiliasi 3 arah lolos (selisih <= 0.01).');

        if ($convertPurchaseStatus) {
            $this->info("Status PO lama (unpaid/paid -> received) dikonversi: {$convertedCount} PO.");
        }

        return self::SUCCESS;
    }

    private function reconcile(): array
    {
        $paidInvoiceTotal = (float) Invoice::where('status', 'paid')->sum('total');
        $invoiceTxTotal = (float) CashTransaction::withTrashed()
            ->where('type', 'in')
            ->where('legacy_source', 'like', 'invoice:%')
            ->sum('amount');
        $invoiceDiff = round($paidInvoiceTotal - $invoiceTxTotal, 2);
        $invoiceOk = abs($invoiceDiff) <= 0.01;

        $hasLegacyPaidPurchases = Purchase::where('status', 'paid')->exists();
        $paidPurchaseTotal = (float) Purchase::where('status', 'paid')->sum('total');
        $purchaseTxTotal = (float) CashTransaction::withTrashed()
            ->where('type', 'out')
            ->where('legacy_source', 'like', 'purchase:%')
            ->sum('amount');
        if (!$hasLegacyPaidPurchases && $purchaseTxTotal > 0) {
            $purchaseDiff = 0.0;
            $purchaseOk = true;
            $purchaseStatus = 'OK (sudah dikonversi)';
        } else {
            $purchaseDiff = round($paidPurchaseTotal - $purchaseTxTotal, 2);
            $purchaseOk = abs($purchaseDiff) <= 0.01;
            $purchaseStatus = $purchaseOk ? 'OK' : 'MISMATCH';
        }

        $expenseTotal = (float) Expense::sum('amount');
        $expenseTxTotal = (float) CashTransaction::withTrashed()
            ->where('type', 'out')
            ->where('legacy_source', 'like', 'expense:%')
            ->sum('amount');
        $expenseDiff = round($expenseTotal - $expenseTxTotal, 2);
        $expenseOk = abs($expenseDiff) <= 0.01;

        $rows = [
            [
                'Invoice Paid -> Cash IN',
                number_format($paidInvoiceTotal, 2, '.', ','),
                number_format($invoiceTxTotal, 2, '.', ','),
                number_format($invoiceDiff, 2, '.', ','),
                $invoiceOk ? 'OK' : 'MISMATCH',
            ],
            [
                'Purchase Paid -> Cash OUT',
                number_format($paidPurchaseTotal, 2, '.', ','),
                number_format($purchaseTxTotal, 2, '.', ','),
                number_format($purchaseDiff, 2, '.', ','),
                $purchaseStatus,
            ],
            [
                'Expense Aktif -> Cash OUT',
                number_format($expenseTotal, 2, '.', ','),
                number_format($expenseTxTotal, 2, '.', ','),
                number_format($expenseDiff, 2, '.', ','),
                $expenseOk ? 'OK' : 'MISMATCH',
            ],
        ];

        return [$invoiceOk && $purchaseOk && $expenseOk, $rows];
    }

    private function renderSummaryTable(array $stats, bool $dryRun): void
    {
        $prefix = $dryRun ? 'Akan ' : '';
        $this->table(
            ['Langkah Backfill', 'Jumlah', 'Total Nominal'],
            [
                [$prefix . 'update Supplier type -> sparepart', $stats['suppliers_updated'], '-'],
                [$prefix . 'sinkron meta Invoice paid', $stats['invoices_paid_synced'], '-'],
                [$prefix . 'buat Cash IN dari Invoice paid', $stats['invoices_paid_tx_created'], number_format($stats['invoices_paid_tx_amount'], 2, '.', ',')],
                [$prefix . 'sinkron meta Invoice unpaid', $stats['invoices_unpaid_synced'], '-'],
                [$prefix . 'buat Bill dari PO unpaid/paid', $stats['purchases_bills_created'], '-'],
                [$prefix . 'buat Cash OUT dari PO paid', $stats['purchases_tx_created'], number_format($stats['purchases_tx_amount'], 2, '.', ',')],
                [$prefix . 'buat Cash OUT dari Expense aktif', $stats['expenses_tx_created'], number_format($stats['expenses_tx_amount'], 2, '.', ',')],
            ]
        );
    }

    private function mapPaymentMethod(?string $method): string
    {
        $normalized = strtolower(trim((string) $method));

        return match ($normalized) {
            'cash' => 'cash',
            'bank_transfer' => 'bank_transfer',
            'qris' => 'qris',
            default => 'other',
        };
    }
}
