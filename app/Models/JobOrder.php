<?php

namespace App\Models;

use App\Models\Supply;
use App\Models\Invoice;
use App\Models\Breakdown;
use App\Models\OrderItem;
use App\Models\CustomerVehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Collection;

class JobOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'unique_id',
        'customer_vehicle_id',
        'km',
        'service_at',
        'status',
        'subtotal',
        'diskon_unit',
        'diskon_value',
        'total',
        'notes',
    ];

    protected $casts = [
        'service_at' => 'datetime',
    ];

    protected $statuses = [
        'draft',
        'new',
        'progress',
        'completed',
        'cancelled'
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function customerVehicle()
    {
        return $this->belongsTo(CustomerVehicle::class);
    }

    public function breakdowns()
    {
        return $this->hasMany(Breakdown::class, 'order_id');
    }

    public function supply()
    {
        return $this->hasOne(Supply::class, 'job_order_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'reference_id', 'id')
            ->whereIn('tipe', ['service', 'services']);
    }

    public function followUp()
    {
        return $this->hasOne(FollowUp::class, 'job_order_id', 'id');
    }

    public function sparepart()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id')
            ->whereHas('product', function ($query) {
                $query->where('tipe', '!=', 'jasa');
            });
    }

    public function service()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id')
            ->whereHas('product', function ($query) {
                $query->where('tipe', 'jasa');
            });
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($jobOrder) {
            $now = now();
            $prefix = 'JO';
            $tanggal = $now->format('d');
            $bulan = $now->format('m');
            $tahun = $now->format('y'); // hanya 2 digit tahun

            // Ambil job order terakhir di tahun yang sama
            $latest = self::whereYear('created_at', $now->year)
                ->where('status', '!=', "estimation")
                ->where('unique_id', 'like', "{$prefix}/%/%/{$tahun}/%")
                ->orderByDesc('created_at')
                ->withTrashed()
                ->first();



            // Ambil nomor urut dari unique_id terakhir
            if ($latest) {
                // Pecah format: JO/dd/mm/yy/0001
                $parts = explode('/', $latest->unique_id);
                $lastUrut = (int) ($parts[4] ?? 0); // ambil bagian terakhir
            } else {
                $lastUrut = 0;
            }

            // Tambah 1
            $nextUrut = $lastUrut + 1;

            // Format dengan padding 4 digit
            $nomorUrut = str_pad($nextUrut, 4, '0', STR_PAD_LEFT);

            $generated = "{$prefix}/{$tanggal}/{$bulan}/{$tahun}/{$nomorUrut}";

            $jobOrder->unique_id = $generated;
        });
    }

    public function statuses()
    {
        if ($this->status == 'progress') {
            $this->statuses = [
                'completed',
            ];
        } else if ($this->status == 'draft') {
            $this->statuses = [
                'progress',
                'completed',
                'cancelled',
            ];
        } else {
            $this->statuses = [];
        }
        return $this->statuses;
    }

    public function getDisplayStatusAction($status)
    {
        // dd($this->status);
        if ($status == 'new') {
            return 'New';
        } else if ($status == 'draft') {
            return 'Draft';
        } else if ($status == 'progress') {
            return 'Proses';
        } else if ($status == 'completed') {
            return 'Selesai';
        } else if ($status == 'cancelled') {
            return 'Batalkan';
        }
    }
    public function getDisplayStatus()
    {
        if ($this->status == 'new') {
            return 'New';
        } else if ($this->status == 'draft') {
            return 'Draft';
        } else if ($this->status == 'progress') {
            return 'Diproses';
        } else if ($this->status == 'completed') {
            return 'Selesai';
        } else if ($this->status == 'cancelled') {
            return 'Dibatalkan';
        }
    }

    public function toStatus()
    {
        if ($this->status == 'New') {
            return 'new';
        } else if ($this->status == 'Draft') {
            return 'draft';
        } else if ($this->status == 'Proses' || $this->status == 'Diproses') {
            return 'progress';
        } else if ($this->status == 'Selesai') {
            return 'completed';
        } else if ($this->status == 'Dibatalkan' || $this->status == 'Batalkan') {
            return 'cancelled';
        }
    }

    public function recalculateTotals()
    {
        $subtotal = $this->orderItems()->sum('total_price');
        $total = $this->orderItems()->sum('price_after_diskon');
        $totalDiscount = $subtotal - $total;

        $this->update([
            'subtotal' => $subtotal,
            'diskon_value' => $totalDiscount,
            'diskon_unit' => 'nominal',
            'total' => $total
        ]);
    }

    public function picIncomeSummary(): Collection
    {
        $summary = collect();

        $this->orderItems->each(function ($item) use ($summary) {
            if (!$item->product || $item->product->tipe !== 'jasa' || $item->pics->isEmpty()) {
                return;
            }

            $share = $item->picIncomeShare();

            foreach ($item->pics as $pic) {
                $current = $summary->get($pic->id, (object) [
                    'employee' => $pic,
                    'services' => 0,
                    'total' => 0.0,
                ]);

                $current->services += 1;
                $current->total += $share;

                $summary->put($pic->id, $current);
            }
        });

        return $summary->sortByDesc('total')->values();
    }
}
