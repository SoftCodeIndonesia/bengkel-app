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
        if ($payable->payment_type === 'installment') {
            $terms = PaymentTerm::query()
                ->lockForUpdate()
                ->where('payable_type', $payable->getMorphClass())
                ->where('payable_id', $payable->id)
                ->orderBy('sequence')
                ->orderBy('id')
                ->get();

            if ($terms->isNotEmpty()) {
                $allocated = [];
                $capacity = [];
                $termIndex = [];
                foreach ($terms as $idx => $t) {
                    $allocated[$t->id] = 0.0;
                    $capacity[$t->id] = round((float) $t->amount, 2);
                    $termIndex[$t->id] = $idx;
                }

                $transactions = $payable->cashTransactions()
                    ->orderBy('transaction_date')
                    ->orderBy('id')
                    ->get();

                $count = $terms->count();

                foreach ($transactions as $tx) {
                    $rem = round((float) $tx->amount, 2);
                    if ($rem <= 0) {
                        continue;
                    }

                    $startIdx = 0;
                    if ($tx->payment_term_id && isset($termIndex[$tx->payment_term_id])) {
                        $targetIdx = $termIndex[$tx->payment_term_id];
                        $targetId = $terms[$targetIdx]->id;
                        $avail = max(0.0, round($capacity[$targetId] - $allocated[$targetId], 2));
                        if ($avail > 0) {
                            $take = min($rem, $avail);
                            $allocated[$targetId] = round($allocated[$targetId] + $take, 2);
                            $rem = round($rem - $take, 2);
                        }
                        $startIdx = $targetIdx + 1;
                    }

                    for ($offset = 0; $offset < $count && $rem > 0.001; $offset++) {
                        $idx = ($startIdx + $offset) % $count;
                        $tId = $terms[$idx]->id;
                        $avail = max(0.0, round($capacity[$tId] - $allocated[$tId], 2));
                        if ($avail <= 0.001) {
                            continue;
                        }
                        $take = min($rem, $avail);
                        $allocated[$tId] = round($allocated[$tId] + $take, 2);
                        $rem = round($rem - $take, 2);
                    }
                }

                foreach ($terms as $t) {
                    $paid = $allocated[$t->id];
                    $t->update([
                        'paid_amount' => $paid,
                        'status' => $this->resolveStatus($paid, (float) $t->amount),
                    ]);
                }
            }
        } elseif ($term) {
            $termPaid = round((float) CashTransaction::where('payment_term_id', $term->id)->sum('amount'), 2);
            $termAmount = round((float) $term->amount, 2);
            $term->update([
                'paid_amount' => $termPaid,
                'status' => $this->resolveStatus($termPaid, $termAmount),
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

            if ($amount > $payable->remaining_amount + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'Nominal melebihi sisa tagihan %s (Rp %s).',
                        $label,
                        number_format($payable->remaining_amount, 0, ',', '.')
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
