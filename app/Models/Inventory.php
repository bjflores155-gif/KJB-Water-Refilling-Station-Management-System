<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = ['product_id', 'name', 'type', 'quantity', 'low_stock_threshold'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /** Skip stock rows that belong to deleted products. */
    public function scopeForActiveProducts(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('product_id')
                ->orWhereHas('product', fn (Builder $p) => $p->whereNull('products.deleted_at'));
        });
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->forActiveProducts()->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }
}
