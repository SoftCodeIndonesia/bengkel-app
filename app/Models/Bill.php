<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'bill_number',
        'source_type',
        'supplier_id',
        'supplier_invoice_number',
        'bill_date',
        'due_date',
        'payment_type',
        'total',
        'paid_amount',
        'status',
        'notes',
        'attachment',
        'original_filename',
        'created_by',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Bill $bill) {
            if (!empty($bill->bill_number)) {
                return;
            }

            $now = now();
            $prefix = 'BILL';
            $tanggal = $now->format('d');
            $bulan = $now->format('m');
            $tahun = $now->format('y');

            $latest = static::withTrashed()
                ->where('bill_number', 'like', "{$prefix}/%/%/{$tahun}/%")
                ->orderByDesc('id')
                ->first();

            $lastUrut = 0;
            if ($latest) {
                $parts = explode('/', $latest->bill_number);
                $lastUrut = (int) ($parts[4] ?? 0);
            }

            $nomorUrut = str_pad($lastUrut + 1, 4, '0', STR_PAD_LEFT);
            $bill->bill_number = "{$prefix}/{$tanggal}/{$bulan}/{$tahun}/{$nomorUrut}";
        });
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(BillItem::class);
    }

    public function paymentTerms()
    {
        return $this->morphMany(PaymentTerm::class, 'payable')->orderBy('sequence');
    }

    public function cashTransactions()
    {
        return $this->morphMany(CashTransaction::class, 'reference');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0.0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function hasPayments(): bool
    {
        return (float) $this->paid_amount > 0 || $this->cashTransactions()->exists();
    }
}
