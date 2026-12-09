<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransaction extends Model
{
    public const TYPES = [
        'stock_in' => 'Stock in',
        'stock_out' => 'Stock out',
        'adjustment' => 'Adjustment',
        'container_return' => 'Container return',
        'order_deduction' => 'Order deduction',
        'order_restore' => 'Order restored',
    ];

    protected $fillable = ['inventory_id', 'user_id', 'order_id', 'type', 'quantity', 'quantity_before', 'quantity_after', 'notes'];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
