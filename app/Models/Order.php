<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'ready_for_pickup' => 'Ready for pickup',
        'out_for_delivery' => 'Out for delivery',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const STATUS_BADGES = [
        'pending' => 'warning',
        'processing' => 'info',
        'ready_for_pickup' => 'primary',
        'out_for_delivery' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];

    public const PAYMENT_STATUSES = ['unpaid' => 'Unpaid', 'partial' => 'Partly paid', 'paid' => 'Paid'];

    public const PAYMENT_BADGES = ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success'];

    protected $fillable = [
        'order_number', 'customer_id', 'user_id', 'fulfillment_type', 'status',
        'payment_status', 'total_amount', 'notes', 'submission_token',
    ];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2'];
    }

    /** Order numbers are built from the row id, so two people saving at once can never clash. */
    public static function numberFor(int $id, ?\DateTimeInterface $date = null): string
    {
        return 'ORD-'.($date ?? now())->format('Ymd').'-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    /** The next statuses this order is allowed to move to. */
    public function allowedTransitions(): array
    {
        return match ($this->status) {
            'pending' => ['processing', 'cancelled'],
            'processing' => [$this->fulfillment_type === 'delivery' ? 'out_for_delivery' : 'ready_for_pickup', 'cancelled'],
            'ready_for_pickup', 'out_for_delivery' => ['completed', 'cancelled'],
            default => [],
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function getPaymentBadgeAttribute(): string
    {
        return self::PAYMENT_BADGES[$this->payment_status] ?? 'secondary';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
