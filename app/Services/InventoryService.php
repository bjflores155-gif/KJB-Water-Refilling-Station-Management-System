<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use DomainException;

class InventoryService
{
    /**
     * Change a stock row by $delta (negative removes stock) and write a history line.
     * Call it inside DB::transaction so the lock holds until the whole action is saved.
     */
    public function adjust(
        Inventory $inventory,
        int $delta,
        string $type,
        ?int $userId = null,
        ?int $orderId = null,
        ?string $notes = null
    ): InventoryTransaction {
        $row = Inventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail();

        $before = (int) $row->quantity;
        $after = $before + $delta;

        if ($after < 0) {
            throw new DomainException("Not enough stock for {$row->name}. Only {$before} left.");
        }

        $row->update(['quantity' => $after]);

        return InventoryTransaction::create([
            'inventory_id' => $row->id,
            'user_id' => $userId,
            'order_id' => $orderId,
            'type' => $type,
            'quantity' => $delta,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'notes' => $notes,
        ]);
    }
}
