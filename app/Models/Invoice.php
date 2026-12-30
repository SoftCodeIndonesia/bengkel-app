<?php

namespace App\Models;

use App\Models\Sales;
use App\Models\JobOrder;
use App\Models\CustomerVehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'unique_id',
        'tipe',
        'reference_id',
        'customer_id',
        'customer_name',
        'customer_address',
        'status',
        'subtotal',
        'diskon_unit',
        'diskon_value',
        'total',
        'date',
        'payment_type',
        'due_date',
        'paid_amount',
    ];

    protected $casts = [
        'date' => 'datetime',
        'due_date' => 'date',
        'paid_amount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function reference()
    {
        if ($this->tipe == 'sales') {
            return $this->belongsTo(Sales::class, 'reference_id');
        } else {
            return $this->belongsTo(JobOrder::class, 'reference_id');
        }
    }

    public function jobOrder()
    {
        return $this->belongsTo(JobOrder::class, 'reference_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sales::class, 'reference_id');
    }

    public function paymentTerms()
    {
        return $this->morphMany(PaymentTerm::class, 'payable')->orderBy('sequence');
    }

    public function cashTransactions()
    {
        return $this->morphMany(CashTransaction::class, 'reference');
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0.0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function hasPayments(): bool
    {
        return (float) $this->paid_amount > 0 || $this->cashTransactions()->exists();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            $invoice->unique_id = 'INV-' . date('Ymd') . '-' . str_pad(static::withTrashed()->count() + 1, 4, '0', STR_PAD_LEFT);
        });
    }
}
