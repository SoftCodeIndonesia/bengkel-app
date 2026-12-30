<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobOrderSublet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'job_order_id',
        'supplier_id',
        'product_id',
        'service_name',
        'description',
        'quantity',
        'vendor_cost',
        'vendor_total',
        'markup_type',
        'markup_value',
        'selling_price',
        'profit',
        'status',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'vendor_cost' => 'decimal:2',
        'vendor_total' => 'decimal:2',
        'markup_value' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit' => 'decimal:2',
    ];

    public static function calculatePricing(
        float $quantity,
        float $vendorCost,
        string $markupType,
        float $markupValue
    ): array {
        $vendorTotal = round($quantity * $vendorCost, 2);

        if ($markupType === 'percentage') {
            $markupAmount = round($vendorTotal * ($markupValue / 100), 2);
        } else {
            $markupAmount = round($markupValue, 2);
        }

        $sellingPrice = round($vendorTotal + $markupAmount, 2);
        $profit = round($sellingPrice - $vendorTotal, 2);

        return [
            'vendor_total' => $vendorTotal,
            'selling_price' => $sellingPrice,
            'profit' => $profit,
        ];
    }

    public function jobOrder()
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function billItems()
    {
        return $this->morphMany(BillItem::class, 'item');
    }

    public function activeBillItem()
    {
        return $this->morphOne(BillItem::class, 'item')->whereHas('bill');
    }

    public function isBilled(): bool
    {
        return $this->activeBillItem()->exists();
    }
}
