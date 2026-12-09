<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment receipt {{ $payment->receipt_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #111; background: #eef3f9; margin: 0; padding: 24px; }
        .receipt { max-width: 380px; margin: 0 auto; background: #fff; padding: 22px 20px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        h1 { font-size: 18px; margin: 0; text-align: center; }
        .sub { text-align: center; font-size: 12px; color: #555; margin: 2px 0 14px; }
        .rows { font-size: 13px; line-height: 1.7; border-top: 1px dashed #999; padding-top: 8px; }
        .rows div { display: flex; justify-content: space-between; gap: 12px; }
        .big { font-size: 18px; font-weight: 700; border-top: 1px dashed #999; margin-top: 8px; padding-top: 8px; }
        .foot { text-align: center; font-size: 12px; color: #555; margin-top: 16px; }
        .actions { max-width: 380px; margin: 16px auto 0; display: flex; gap: 8px; justify-content: center; }
        .actions button, .actions a { font: inherit; padding: 8px 16px; border-radius: 6px; border: 1px solid #0a5bd3; background: #0a5bd3; color: #fff; cursor: pointer; text-decoration: none; }
        .actions a { background: #fff; color: #0a5bd3; }
        @media print { body { background: #fff; padding: 0; } .receipt { box-shadow: none; max-width: 100%; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="receipt">
    <h1>{{ config('app.name') }}</h1>
    <div class="sub">Payment receipt</div>

    <div class="rows">
        <div><span>Receipt no.</span><strong>{{ $payment->receipt_number }}</strong></div>
        <div><span>Date</span><span>{{ $payment->paid_at->format('M d, Y g:i A') }}</span></div>
        <div><span>Order</span><span>{{ $payment->order->order_number }}</span></div>
        <div><span>Customer</span><span>{{ $payment->order->customer->name }}</span></div>
        <div><span>Method</span><span>{{ $payment->method === 'gcash' ? 'GCash' : 'Cash' }}</span></div>
        @if ($payment->reference_number)<div><span>GCash ref.</span><span>{{ $payment->reference_number }}</span></div>@endif
        @if ($payment->user)<div><span>Received by</span><span>{{ $payment->user->name }}</span></div>@endif
    </div>

    <div class="rows" style="margin-top:8px">
        <div><span>Order total</span><span>₱{{ number_format($payment->order->total_amount, 2) }}</span></div>
        <div class="big"><span>Amount paid</span><span>₱{{ number_format($payment->amount, 2) }}</span></div>
        @if ($payment->method === 'cash')
            <div><span>Cash received</span><span>₱{{ number_format($payment->amount_tendered, 2) }}</span></div>
            <div><span>Change</span><span>₱{{ number_format($payment->change_amount, 2) }}</span></div>
        @endif
        <div><span>Balance after this payment</span><span>₱{{ number_format($balanceAfter, 2) }}</span></div>
    </div>

    <div class="foot">Thank you!</div>
</div>
<div class="actions">
    <button type="button" onclick="window.print()">Print</button>
    <a href="{{ route('orders.show', $payment->order) }}">Back to order</a>
</div>
</body>
</html>
