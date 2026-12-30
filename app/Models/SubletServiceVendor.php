<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubletServiceVendor extends Model
{
    use HasFactory;

    public const FRT_RATE = 100000;

    protected $fillable = [
        'product_id',
        'supplier_id',
        'vendor_cost',
        'frt',
        'selling_price',
        'notes',
    ];

    protected $casts = [
        'vendor_cost' => 'decimal:2',
        'frt' => 'decimal:2',
        'selling_price' => 'decimal:2',
    ];

    public static function calculateSellingPriceFromFrt(float $frt): float
    {
        return (float) ceil(self::FRT_RATE * $frt);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getProfitAttribute(): float
    {
        return round((float) $this->selling_price - (float) $this->vendor_cost, 2);
    }
}
