<?php

// app/Models/Supplier.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Supplier extends Model
{
    use HasFactory;

    public const TYPE_SPAREPART = 'sparepart';
    public const TYPE_SUBLET = 'sublet';
    public const TYPE_BOTH = 'both';

    protected $fillable = ['name', 'phone', 'email', 'address', 'type'];

    public function scopeSparepart($query)
    {
        return $query->whereIn('type', [self::TYPE_SPAREPART, self::TYPE_BOTH]);
    }

    public function scopeSublet($query)
    {
        return $query->whereIn('type', [self::TYPE_SUBLET, self::TYPE_BOTH]);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function sublets()
    {
        return $this->hasMany(JobOrderSublet::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function subletServiceVendors()
    {
        return $this->hasMany(SubletServiceVendor::class);
    }

    public function subletServices()
    {
        return $this->belongsToMany(Product::class, 'sublet_service_vendors', 'supplier_id', 'product_id')
            ->withPivot(['vendor_cost', 'selling_price', 'notes'])
            ->withTimestamps();
    }
}
