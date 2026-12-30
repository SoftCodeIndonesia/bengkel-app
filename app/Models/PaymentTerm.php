<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentTerm extends Model
{
    use HasFactory;

    protected $fillable = [
        'payable_type',
        'payable_id',
        'sequence',
        'name',
        'amount',
        'paid_amount',
        'due_date',
        'status',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function payable()
    {
        return $this->morphTo();
    }

    public function cashTransactions()
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }
}
