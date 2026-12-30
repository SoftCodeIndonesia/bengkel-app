<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashTransactionService
{
    public const VALID_PAYMENT_METHODS = ['cash', 'bank_transfer', 'qris', 'other'];

    public function recordCashIn(array $data): CashTransaction
    {
        $amount = $this->validateBaseFields($data);

        if (!empty($data['expense_category_id'])) {
            throw ValidationException::withMessages([
                'expense_category_id' => 'Cash IN tidak boleh memiliki kategori pengeluaran.',
            ]);
        }

        $invoiceId = $data['reference_id'] ?? $data['invoice_id'] ?? null;
        if (empty($invoiceId)) {
            throw ValidationException::withMessages([
                'reference_id' => 'Cash IN wajib bersumber dari Invoice (SO/WO).',
            ]);
        }

        return DB::transaction(function () use ($data, $invoiceId, $amount) {
            $invoice = Invoice::query()->lockForUpdate()->find($invoiceId);
            if (!$invoice) {
                throw ValidationException::withMessages([
                    'reference_id' => 'Invoice tidak ditemukan.',
                ]);
            }

            $term = $this->resolveAndValidatePayable($invoice, $amount, $data['payment_term_id'] ?? null, 'Invoice');

            $transaction = CashTransaction::create([
                'type' => 'in',
                'transaction_date' => $data['transaction_date'],
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'reference_type' => 'invoice',
                'reference_id' => $invoice->id,
                'payment_term_id' => $term?->id,
                'expense_category_id' => null,
                'description' => $data['description'] ?? null,
                'attachment' => $data['attachment'] ?? null,
                'original_filename' => $data['original_filename'] ?? null,
                'recorded_by' => $data['recorded_by'] ?? auth()->id(),
            ]);

            $this->recalculatePayableStatus($invoice, $term);

            return $transaction;
        });
    }

    public function recordCashOut(array $data): CashTransaction
    {
        $amount = $this->validateBaseFields($data);

        $billId = $data['bill_id'] ?? (($data['reference_type'] ?? null) === 'bill' ? ($data['reference_id'] ?? null) : null);

        if (!empty($billId)) {
            if (!empty($data['expense_category_id'])) {
                throw ValidationException::withMessages([
                    'expense_category_id' => 'Cash OUT dengan referensi Tagihan tidak boleh memiliki kategori pengeluaran operasional.',
                ]);
            }

            return DB::transaction(function () use ($data, $billId, $amount) {
                $bill = Bill::query()->lockForUpdate()->find($billId);
                if (!$bill) {
                    throw ValidationException::withMessages([
                        'reference_id' => 'Tagihan tidak ditemukan.',
                    ]);
                }

                $term = $this->resolveAndValidatePayable($bill, $amount, $data['payment_term_id'] ?? null, 'Tagihan');

                $transaction = CashTransaction::create([
                    'type' => 'out',
                    'transaction_date' => $data['transaction_date'],
                    'payment_method' => $data['payment_method'],
                    'amount' => $amount,
                    'reference_type' => 'bill',
                    'reference_id' => $bill->id,
                    'payment_term_id' => $term?->id,
                    'expense_category_id' => null,
                    'description' => $data['description'] ?? null,
                    'attachment' => $data['attachment'] ?? null,
                    'original_filename' => $data['original_filename'] ?? null,
                    'recorded_by' => $data['recorded_by'] ?? auth()->id(),
                ]);

                $this->recalculatePayableStatus($bill, $term);

                return $transaction;
            });
        }

        // Non-reference operational Cash OUT
        if (!empty($data['payment_term_id'])) {
            throw ValidationException::withMessages([
                'payment_term_id' => 'Pengeluaran tanpa referensi tidak boleh memiliki tahapan pembayaran.',
            ]);
        }

        $categoryId = $data['expense_category_id'] ?? null;
        if (empty($categoryId) || !ExpenseCategory::where('id', $categoryId)->exists()) {
            throw ValidationException::withMessages([
                'expense_category_id' => 'Cash OUT tanpa referensi wajib memilih kategori pengeluaran yang valid.',
            ]);
        }

        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            throw ValidationException::withMessages([
                'description' => 'Keterangan wajib diisi untuk Cash OUT tanpa referensi.',
            ]);
        }

        return DB::transaction(function () use ($data, $categoryId, $description, $amount) {
            return CashTransaction::create([
                'type' => 'out',
                'transaction_date' => $data['transaction_date'],
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'reference_type' => null,
                'reference_id' => null,
                'payment_term_id' => null,
                'expense_category_id' => $categoryId,
                'description' => $description,
                'attachment' => $data['attachment'] ?? null,
                'original_filename' => $data['original_filename'] ?? null,
                'recorded_by' => $data['recorded_by'] ?? auth()->id(),
            ]);
        });
    }

    public function deleteTransaction(CashTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $referenceType = $transaction->reference_type;
            $referenceId = $transaction->reference_id;
            $paymentTermId = $transaction->payment_term_id;

            $transaction->delete();

            $payable = match ($referenceType) {
                'invoice' => Invoice::query()->lockForUpdate()->find($referenceId),
                'bill' => Bill::query()->lockForUpdate()->find($referenceId),
                default => null,
            };

            if ($payable) {
                $term = $paymentTermId ? PaymentTerm::query()->lockForUpdate()->find($paymentTermId) : null;
                $this->recalculatePayableStatus($payable, $term);
            }
        });
    }

    public function recalculatePayableStatus(Invoice|Bill $payable, ?PaymentTerm $term = null): void
    {
        if ($term) {
            $termPaid = round((float) CashTransaction::where('payment_term_id', $term->id)->sum('amount'), 2);
            $termAmount = round((float) $term->amount, 2);

            $termStatus = $this->resolveStatus($termPaid, $termAmount);
            $term->update([
                'paid_amount' => $termPaid,
                'status' => $termStatus,
            ]);
        }

        $payablePaid = round((float) $payable->cashTransactions()->sum('amount'), 2);
        $payableTotal = round((float) $payable->total, 2);
        $payableStatus = $this->resolveStatus($payablePaid, $payableTotal);

        $payable->update([
            'paid_amount' => $payablePaid,
            'status' => $payableStatus,
        ]);
    }

    private function validateBaseFields(array $data): float
    {
        if (empty($data['transaction_date'])) {
            throw ValidationException::withMessages([
                'transaction_date' => 'Tanggal transaksi wajib diisi.',
            ]);
        }

        $method = $data['payment_method'] ?? '';
        if (!in_array($method, self::VALID_PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran tidak valid.',
            ]);
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih dari 0.',
            ]);
        }

        return $amount;
    }

    private function resolveAndValidatePayable(
        Invoice|Bill $payable,
        float $amount,
        mixed $paymentTermId,
        string $label
    ): ?PaymentTerm {
        if ($payable->status === 'paid' || $payable->remaining_amount <= 0.001) {
            throw ValidationException::withMessages([
                'reference_id' => "{$label} ini sudah lunas.",
            ]);
        }

        if ($payable->payment_type === 'installment') {
            if (empty($paymentTermId)) {
                throw ValidationException::withMessages([
                    'payment_term_id' => "Tahapan pembayaran wajib dipilih untuk {$label} bertahap.",
                ]);
            }

            $term = PaymentTerm::query()
                ->lockForUpdate()
                ->where('id', $paymentTermId)
                ->where('payable_type', $payable->getMorphClass())
                ->where('payable_id', $payable->id)
                ->first();

            if (!$term) {
                throw ValidationException::withMessages([
                    'payment_term_id' => "Tahapan pembayaran tidak sesuai dengan {$label} yang dipilih.",
                ]);
            }

            if ($term->status === 'paid' || $term->remaining_amount <= 0.001) {
                throw ValidationException::withMessages([
                    'payment_term_id' => 'Tahapan pembayaran ini sudah lunas.',
                ]);
            }

            if ($amount > $term->remaining_amount + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'Nominal melebihi sisa tahapan "%s" (Rp %s).',
                        $term->name,
                        number_format($term->remaining_amount, 2, ',', '.')
                    ),
                ]);
            }

            return $term;
        }

        if (!empty($paymentTermId)) {
            throw ValidationException::withMessages([
                'payment_term_id' => "{$label} ini tidak menggunakan pembayaran bertahap.",
            ]);
        }

        if ($amount > $payable->remaining_amount + 0.001) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'Nominal melebihi sisa %s (Rp %s).',
                    $label,
                    number_format($payable->remaining_amount, 2, ',', '.')
                ),
            ]);
        }

        return null;
    }

    private function resolveStatus(float $paid, float $total): string
    {
        if ($paid <= 0.001) {
            return 'unpaid';
        }

        if ($paid >= $total - 0.001) {
            return 'paid';
        }

        return 'partial';
    }
}
