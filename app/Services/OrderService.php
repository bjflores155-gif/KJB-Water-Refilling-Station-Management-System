<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /**
     * Move an order to a new status. One place for every rule, so the Orders and
     * Deliveries screens can never disagree. Throws DomainException with a plain message.
     */
    public function transition(Order $order, string $new, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $new, $userId) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($new, $locked->allowedTransitions(), true)) {
                throw new DomainException("This order can't move from {$locked->status_label} to ".Order::STATUSES[$new].'.');
            }

            if ($new === 'cancelled' && $locked->payments()->exists()) {
                throw new DomainException("This order already has payments, so it can't be cancelled.");
            }

            if ($new === 'out_for_delivery' && $locked->delivery && ! $locked->delivery->delivery_person_id) {
                throw new DomainException('Assign delivery staff on the Deliveries page before sending this order out.');
            }

            $locked->update(['status' => $new]);

            if ($new === 'cancelled') {
                foreach ($locked->items as $item) {
                    $stock = Inventory::where('product_id', $item->product_id)->where('type', 'filled')->first();
                    if ($stock) {
                        $this->inventory->adjust($stock, $item->quantity, 'order_restore', $userId, $locked->id, 'Order cancelled');
                    }
                }
            }

            $deliveryStatus = ['out_for_delivery' => 'out_for_delivery', 'completed' => 'delivered', 'cancelled' => 'failed'][$new] ?? null;
            if ($deliveryStatus && $locked->delivery) {
                $locked->delivery->update([
                    'status' => $deliveryStatus,
                    'delivered_at' => $new === 'completed' ? now() : null,
                ]);
            }

            return $locked;
        });
    }
}
