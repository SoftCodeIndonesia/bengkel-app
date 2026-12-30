<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'transaction_number',
        'type',
        'transaction_date',
        'payment_method',
        'amount',
        'reference_type',
        'reference_id',
        'payment_term_id',
        'expense_category_id',
        'description',
        'attachment',
        'original_filename',
        'recorded_by',
        'legacy_source',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (CashTransaction $transaction) {
            if (!empty($transaction->transaction_number)) {
                return;
            }

            $now = now();
            $prefix = $transaction->type === 'in' ? 'CIN' : 'COUT';
            $tanggal = $now->format('d');
            $bulan = $now->format('m');
            $tahun = $now->format('y');

            $latest = static::withTrashed()
                ->where('transaction_number', 'like', "{$prefix}/%/%/{$tahun}/%")
                ->orderByDesc('id')
                ->first();

            $lastUrut = 0;
            if ($latest) {
                $parts = explode('/', $latest->transaction_number);
                $lastUrut = (int) ($parts[4] ?? 0);
            }

            $nomorUrut = str_pad($lastUrut + 1, 4, '0', STR_PAD_LEFT);
            $transaction->transaction_number = "{$prefix}/{$tanggal}/{$bulan}/{$tahun}/{$nomorUrut}";
        });
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function paymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function expenseCategory()
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
