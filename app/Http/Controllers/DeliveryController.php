<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\User;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'open');
        $q = trim((string) $request->query('q'));

        $deliveries = Delivery::query()
            ->with(['order.customer', 'deliveryPerson'])
            ->when($status === 'open', fn ($x) => $x
                ->whereIn('status', ['pending', 'assigned', 'out_for_delivery', 'failed'])
                ->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled')))
            ->when(array_key_exists($status, Delivery::STATUSES), fn ($x) => $x->where('status', $status))
            ->when($request->query('staff'), fn ($x, $s) => $s === 'none'
                ? $x->whereNull('delivery_person_id')
                : $x->where('delivery_person_id', $s))
            ->when($request->query('date'), fn ($x, $d) => $x->whereDate('scheduled_at', $d))
            ->when($q !== '', function ($x) use ($q) {
                $x->whereHas('order', function ($o) use ($q) {
                    $o->where('order_number', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
                });
            })
            ->orderByRaw('scheduled_at IS NULL')
            ->orderBy('scheduled_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $open = fn () => Delivery::whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled'));

        return view('deliveries.index', [
            'deliveries' => $deliveries,
            'staff' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'counts' => [
                'waiting' => $open()->whereIn('status', ['pending', 'assigned'])->count(),
                'out' => $open()->where('status', 'out_for_delivery')->count(),
                'today' => Delivery::where('status', 'delivered')->whereDate('delivered_at', today())->count(),
                'failed' => $open()->where('status', 'failed')->count(),
            ],
        ]);
    }

    public function edit(Delivery $delivery): View|RedirectResponse
    {
        if ($message = $this->lockedReason($delivery)) {
            return redirect()->route('deliveries.index')->with('error', $message);
        }

        $delivery->load('order.customer');

        return view('deliveries.edit', [
            'delivery' => $delivery,
            'staff' => User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }

    public function update(Request $request, Delivery $delivery): RedirectResponse
    {
        if ($message = $this->lockedReason($delivery)) {
            return redirect()->route('deliveries.index')->with('error', $message);
        }

        $data = $request->validate([
            'delivery_person_id' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'scheduled_at' => ['nullable', 'date'],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['address.required' => 'Enter the delivery address.']);

        if ($delivery->status === 'out_for_delivery' && empty($data['delivery_person_id'])) {
            return back()->withInput()->withErrors(['delivery_person_id' => 'A delivery that is out needs a driver.']);
        }

        $status = $delivery->status;
        if (in_array($status, ['pending', 'assigned', 'failed'], true)) {
            $status = ! empty($data['delivery_person_id']) ? 'assigned' : 'pending';
        }

        $delivery->update([
            'delivery_person_id' => $data['delivery_person_id'] ?: null,
            'scheduled_at' => $data['scheduled_at'] ?: null,
            'address' => $data['address'],
            'notes' => $data['notes'] ?? null,
            'status' => $status,
        ]);

        return redirect()->route('deliveries.index')->with('success', 'Delivery for '.$delivery->order->order_number.' saved.');
    }

    public function status(Request $request, Delivery $delivery, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['dispatch', 'deliver', 'fail'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $userId = $request->user()->id;

        try {
            DB::transaction(function () use ($delivery, $data, $orders, $userId) {
                $d = Delivery::whereKey($delivery->id)->lockForUpdate()->with('order')->firstOrFail();
                $order = $d->order;

                switch ($data['action']) {
                    case 'dispatch':
                        if (! in_array($d->status, ['assigned', 'failed'], true)) {
                            throw new DomainException($d->status === 'pending'
                                ? 'Assign delivery staff first.'
                                : 'This delivery is already '.strtolower($d->status_label).'.');
                        }
                        if (! $d->delivery_person_id) {
                            throw new DomainException('Assign delivery staff first.');
                        }
                        if ($order->status === 'pending') {
                            $order = $orders->transition($order, 'processing', $userId);
                        }
                        if ($order->status === 'processing') {
                            $orders->transition($order, 'out_for_delivery', $userId);
                        } elseif ($order->status === 'out_for_delivery') {
                            $d->update(['status' => 'out_for_delivery']);
                        } else {
                            throw new DomainException("This order is {$order->status_label}, so it can't be sent out.");
                        }
                        break;

                    case 'deliver':
                        if ($d->status !== 'out_for_delivery') {
                            throw new DomainException('Only deliveries that are out can be marked delivered.');
                        }
                        $orders->transition($order, 'completed', $userId);
                        break;

                    case 'fail':
                        if ($d->status !== 'out_for_delivery') {
                            throw new DomainException('Only deliveries that are out can be marked failed.');
                        }
                        $line = 'Failed: '.(trim((string) ($data['reason'] ?? '')) ?: 'no reason given');
                        $d->update(['status' => 'failed', 'notes' => trim(($d->notes ? $d->notes."\n" : '').$line)]);
                        break;
                }
            });
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = [
            'dispatch' => 'Delivery is out.',
            'deliver' => 'Delivery marked as delivered. The order is completed.',
            'fail' => 'Delivery marked as failed. Reassign or try again from Edit.',
        ][$data['action']];

        return back()->with('success', $message);
    }

    private function lockedReason(Delivery $delivery): ?string
    {
        $delivery->loadMissing('order');

        if ($delivery->status === 'delivered') {
            return 'This delivery is already done and can no longer be edited.';
        }
        if ($delivery->order->status === 'cancelled') {
            return 'This order was cancelled, so its delivery can no longer be edited.';
        }

        return null;
    }
}
