<?php

// app/Models/Purchase.php
namespace App\Models;

use App\Models\Supplier;
use App\Models\PurchaseItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'supplier_id',
        'purchase_date',
        'total',
        'notes',
        'status',
        'source_documents',
        'original_filename',
        'payment_date',
    ];

    protected $statusColors = [
        'draft' => 'bg-blue-600 text-white',
        'ordered' => 'bg-yellow-600 text-white',
        'received' => 'bg-green-600 text-white',
        'cancelled' => 'bg-red-600 text-white',
        'unpaid' => 'bg-gray-600 text-white',
        'paid' => 'bg-green-600 text-white',
    ];
    protected $statusText = [
        'draft' => 'Draft',
        'ordered' => 'Dipesan',
        'received' => 'Diterima',
        'cancelled' => 'Dibatalkan',
        'unpaid' => 'Belum Lunas',
        'paid' => 'Lunas',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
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

    public function statusText()
    {
        return $this->statusText[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusColor()
    {
        return $this->statusColors[$this->status] ?? 'bg-gray-600 text-white';
    }
}
