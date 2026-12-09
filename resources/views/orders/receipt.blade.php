<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #111; background: #eef3f9; margin: 0; padding: 24px; }
        .receipt { max-width: 380px; margin: 0 auto; background: #fff; padding: 22px 20px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        h1 { font-size: 18px; margin: 0; text-align: center; }
        .sub { text-align: center; font-size: 12px; color: #555; margin: 2px 0 14px; }
        .meta { font-size: 12px; line-height: 1.6; border-top: 1px dashed #999; border-bottom: 1px dashed #999; padding: 8px 0; margin-bottom: 10px; }
        .meta div { display: flex; justify-content: space-between; gap: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; font-weight: 600; border-bottom: 1px solid #ccc; padding: 4px 0; }
        td { padding: 4px 0; vertical-align: top; }
        .r { text-align: right; }
        .totals { border-top: 1px dashed #999; margin-top: 8px; padding-top: 8px; font-size: 13px; }
        .totals div { display: flex; justify-content: space-between; padding: 2px 0; }
        .grand { font-size: 16px; font-weight: 700; }
        .foot { text-align: center; font-size: 12px; color: #555; margin-top: 16px; }
        .actions { max-width: 380px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: center; }
        .actions button, .actions a { font: inherit; padding: 8px 16px; border-radius: 6px; border: 1px solid #0a5bd3; background: #0a5bd3; color: #fff; cursor: pointer; text-decoration: none; }
        .actions a { background: #fff; color: #0a5bd3; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt { box-shadow: none; max-width: 100%; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
@php
    $paid = (float) $order->payments->sum('amount');
    $balance = max(0, (float) $order->total_amount - $paid);
@endphp
<div class="receipt">
    <h1>{{ config('app.name') }}</h1>
    <div class="sub">Official receipt</div>

    <div class="meta">
        <div><span>Order</span><strong>{{ $order->order_number }}</strong></div>
        <div><span>Date</span><span>{{ $order->created_at->format('M d, Y g:i A') }}</span></div>
        <div><span>Customer</span><span>{{ $order->customer->name }}</span></div>
        <div><span>{{ ucfirst($order->fulfillment_type) }}</span><span>{{ $order->fulfillment_type === 'delivery' ? \Illuminate\Support\Str::limit($order->delivery?->address, 40) : 'At the station' }}</span></div>
        @if ($order->user)<div><span>Served by</span><span>{{ $order->user->name }}</span></div>@endif
    </div>

    <table>
        <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr></thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="r">{{ $item->quantity }}</td>
                <td class="r">{{ number_format($item->unit_price, 2) }}</td>
                <td class="r">{{ number_format($item->subtotal, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="grand"><span>Total</span><span>₱{{ number_format($order->total_amount, 2) }}</span></div>
        @foreach ($order->payments as $payment)
            <div><span>{{ $payment->method === 'gcash' ? 'GCash' : 'Cash' }} paid</span><span>₱{{ number_format($payment->amount, 2) }}</span></div>
            @if ($payment->change_amount > 0)
                <div><span>Change</span><span>₱{{ number_format($payment->change_amount, 2) }}</span></div>
            @endif
        @endforeach
        <div><span>Balance</span><span>₱{{ number_format($balance, 2) }}</span></div>
        <div><span>Payment</span><span>{{ $order->payment_label }}</span></div>
    </div>

    <div class="foot">Thank you for your order.</div>
</div>

<div class="actions">
    <button type="button" onclick="window.print()">Print</button>
    <a href="{{ route('orders.show', $order) }}">Back to order</a>
</div>
</body>
</html>
