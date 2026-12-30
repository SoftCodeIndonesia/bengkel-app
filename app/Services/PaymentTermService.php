<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentTermService
{
    public const VALID_PAYMENT_TYPES = ['cash', 'tempo', 'installment'];

    /**
     * Validate and synchronize payment terms for an Invoice or Bill.
     *
     * @param  array<int, array{name?: string|null, amount?: float|int|string|null, due_date?: string|null}>  $terms
     */
    public function syncTerms(Invoice|Bill $payable, string $paymentType, float $total, array $terms = []): void
    {
        if (!in_array($paymentType, self::VALID_PAYMENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'payment_type' => 'Tipe pembayaran tidak valid.',
            ]);
        }

        if ($payable->hasPayments()) {
            throw ValidationException::withMessages([
                'payment_type' => 'Skema atau tahapan pembayaran tidak dapat diubah karena sudah ada transaksi kas.',
            ]);
        }

        $normalizedTerms = [];

        if ($paymentType === 'installment') {
            $normalizedTerms = $this->validateInstallmentTerms($terms, $total);
        }

        DB::transaction(function () use ($payable, $normalizedTerms) {
            $payable->paymentTerms()->delete();

            foreach ($normalizedTerms as $index => $term) {
                PaymentTerm::create([
                    'payable_type' => $payable->getMorphClass(),
                    'payable_id' => $payable->id,
                    'sequence' => $index + 1,
                    'name' => $term['name'],
                    'amount' => $term['amount'],
                    'paid_amount' => 0,
                    'due_date' => $term['due_date'],
                    'status' => 'unpaid',
                ]);
            }
        });
    }

    /**
     * @param  array<int, array{name?: string|null, amount?: float|int|string|null, due_date?: string|null}>  $terms
     * @return array<int, array{name: string, amount: float, due_date: string|null}>
     */
    private function validateInstallmentTerms(array $terms, float $total): array
    {
        $terms = array_values($terms);

        if (count($terms) < 2) {
            throw ValidationException::withMessages([
                'terms' => 'Pembayaran bertahap minimal harus memiliki 2 tahapan.',
            ]);
        }

        $normalized = [];
        $sum = 0.0;

        foreach ($terms as $index => $term) {
            $name = trim((string) ($term['name'] ?? ''));
            $amount = round((float) ($term['amount'] ?? 0), 2);
            $dueDate = !empty($term['due_date']) ? (string) $term['due_date'] : null;

            if ($name === '') {
                throw ValidationException::withMessages([
                    "terms.{$index}.name" => 'Nama pembayaran pada tahap ke-' . ($index + 1) . ' wajib diisi.',
                ]);
            }

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    "terms.{$index}.amount" => 'Nominal pada tahap "' . $name . '" harus lebih dari 0.',
                ]);
            }

            $sum += $amount;
            $normalized[] = [
                'name' => $name,
                'amount' => $amount,
                'due_date' => $dueDate,
            ];
        }

        $roundedTotal = round($total, 2);
        if (abs(round($sum, 2) - $roundedTotal) > 0.01) {
            throw ValidationException::withMessages([
                'terms' => sprintf(
                    'Total nominal seluruh tahapan (Rp %s) harus sama dengan total tagihan (Rp %s).',
                    number_format($sum, 2, ',', '.'),
                    number_format($roundedTotal, 2, ',', '.')
                ),
            ]);
        }

        return $normalized;
    }
}
