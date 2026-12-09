<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    public const STATUSES = [
        'pending' => 'Not assigned',
        'assigned' => 'Assigned',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'failed' => 'Failed',
    ];

    public const BADGES = [
        'pending' => 'warning',
        'assigned' => 'info',
        'out_for_delivery' => 'primary',
        'delivered' => 'success',
        'failed' => 'danger',
    ];

    protected $fillable = ['order_id', 'delivery_person_id', 'address', 'scheduled_at', 'delivered_at', 'status', 'notes'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::BADGES[$this->status] ?? 'secondary';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_person_id');
    }
}
