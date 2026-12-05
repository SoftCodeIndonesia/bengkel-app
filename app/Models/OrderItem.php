<?php

namespace App\Models;

use App\Models\Product;
use App\Models\JobOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['product_id', 'buying_price', 'order_id', 'quantity', 'unit_price', 'total_price', 'diskon_value', 'price_after_diskon'];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function supplyItem(): HasOne
    {
        return $this->hasOne(SupplyItem::class, 'item_id', 'id');
    }

    public function jobOrder()
    {
        return $this->belongsTo(JobOrder::class, 'order_id');
    }

    public function pics(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'employee_order_item')->withTimestamps();
    }

    public function syncPics(array $employeeIds = []): void
    {
        if ($this->product && $this->product->tipe === 'jasa') {
            $this->pics()->sync(array_values(array_unique($employeeIds)));
            return;
        }

        $this->pics()->detach();
    }

    public function picIncomeShare(): float
    {
        $count = $this->pics->count();

        if ($count === 0) {
            return 0.0;
        }

        return (float) $this->price_after_diskon / $count;
    }

    public function calculateTotal()
    {
        $subtotal = $this->unit_price * $this->quantity;

        $diskon = $this->diskon_value;

        $this->price_after_diskon = $subtotal - $diskon;
        $this->total_price = $this->price_after_diskon;
        $this->save();
    }
}
