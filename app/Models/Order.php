<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PLACED = 'placed';
    public const STATUS_ONGOING = 'ongoing';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REPLAYED = 'replayed';

    protected $fillable = [
        'vendor_id',
        'product_id',
        'user_id',
        'quantity',
        'unit_price',
        'total_price',
        'customer_name',
        'customer_email',
        'status',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function idempotencyRecord()
    {
        return $this->hasOne(IdempotencyKey::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeStatus($query, ?string $status = null)
    {
        if ($status && in_array($status, [self::STATUS_PLACED, self::STATUS_ONGOING, self::STATUS_SUCCESSFUL, self::STATUS_FAILED, self::STATUS_REPLAYED])) {
            return $query->where('status', $status);
        }
        
        return $query;
    }

    public function scopeForVendor($query, int $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function scopeForProduct($query, ?int $productId = null)
    {
        if ($productId) {
            return $query->where('product_id', $productId);
        }
        
        return $query;
    }

    protected static function booted(): void
    {
        static::created(function (Order $order) {
            $order->invoice()->create([
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'vendor_id' => $order->vendor_id,
                'amount' => $order->total_price,
                'status' => Invoice::STATUS_PENDING,
            ]);
        });

        static::updated(function (Order $order) {
            if ($order->wasChanged('status') && $order->status === 'replayed' && $order->invoice) {
                $order->invoice->markAsPaid();
            }
        });
    }
}
