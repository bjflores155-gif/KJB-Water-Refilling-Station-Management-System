@extends('layouts.app')
@section('title', 'Sales reports')

@section('content')
    <div class="ws-card mb-3 no-print">
        <div class="ws-card-body">
            <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="period" class="form-label fw-semibold mb-1">Report</label>
                    <select name="period" id="period" class="form-select">
                        @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'annual' => 'Annual'] as $key => $name)
                            <option value="{{ $key }}" @selected($period === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="date" class="form-label fw-semibold mb-1">Any date in the period</label>
                    <input type="date" name="date" id="date" value="{{ $date }}" class="form-control">
                </div>
                <div class="col-12 col-md-6 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Show report</button>
                    <button class="btn btn-outline-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Print</button>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <h2 class="h4 mb-0">{{ ucfirst($period) }} sales report</h2>
        <div class="text-secondary">{{ $label }}</div>
        <div class="print-only small text-secondary">{{ config('app.name') }} - printed {{ now()->format('M d, Y g:i A') }} by {{ auth()->user()->name }}</div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Sales collected', '₱'.number_format($summary['sales'], 2), 'fa-peso-sign'],
            ['Cash', '₱'.number_format($summary['cash'], 2), 'fa-money-bill-wave'],
            ['GCash', '₱'.number_format($summary['gcash'], 2), 'fa-mobile-screen'],
            ['Payments received', number_format($summary['payment_count']), 'fa-receipt'],
            ['Orders placed', number_format($summary['orders']), 'fa-clipboard-list'],
            ['Value of orders', '₱'.number_format($summary['orders_value'], 2), 'fa-tags'],
            ['Orders completed', number_format($summary['completed']), 'fa-circle-check'],
            ['Orders cancelled', number_format($summary['cancelled']), 'fa-ban'],
        ] as [$label2, $value, $icon])
            <div class="col-6 col-xl-3">
                <div class="ws-card ws-stat">
                    <span class="ws-stat-icon"><i class="fa-solid {{ $icon }}"></i></span>
                    <div style="min-width:0"><div class="ws-stat-value text-truncate" style="font-size:1.35rem">{{ $value }}</div><div class="ws-stat-label">{{ $label2 }}</div></div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="small text-secondary">Sales collected is the money received in this period. Orders placed and their value are counted by the day the order was created, with cancelled orders left out.</p>

    @if ($period !== 'daily')
        <div class="ws-card mb-3">
            <div class="ws-card-head"><h2 class="h6 mb-0">Sales over the period</h2></div>
            <div class="ws-card-body"><div style="position:relative;height:260px"><canvas id="reportChart" role="img" aria-label="Bar chart of sales collected for each part of the period"></canvas></div></div>
        </div>

        <div class="ws-card mb-3">
            <div class="ws-card-head"><h2 class="h6 mb-0">{{ $period === 'annual' ? 'By month' : 'By day' }}</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>{{ $period === 'annual' ? 'Month' : 'Day' }}</th><th class="text-end">Orders</th><th class="text-end">Order value</th><th class="text-end">Payments</th><th class="text-end">Sales collected</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="text-end">{{ $row['orders'] }}</td>
                            <td class="text-end">₱{{ number_format($row['orders_value'], 2) }}</td>
                            <td class="text-end">{{ $row['payments'] }}</td>
                            <td class="text-end fw-semibold">₱{{ number_format($row['sales'], 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th>
                            <th class="text-end">{{ collect($rows)->sum('orders') }}</th>
                            <th class="text-end">₱{{ number_format(collect($rows)->sum('orders_value'), 2) }}</th>
                            <th class="text-end">{{ collect($rows)->sum('payments') }}</th>
                            <th class="text-end">₱{{ number_format(collect($rows)->sum('sales'), 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <div class="ws-card mb-3">
        <div class="ws-card-head"><h2 class="h6 mb-0">Best-selling products</h2></div>
        @if ($bestSellers->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-bottle-water d-block"></i>No product sales in this period.</div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th style="width:60px">#</th><th>Product</th><th class="text-end">Units sold</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                    @foreach ($bestSellers as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td class="text-end">{{ number_format($item->units) }}</td>
                            <td class="text-end">₱{{ number_format($item->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($period === 'daily')
        <div class="ws-card">
            <div class="ws-card-head"><h2 class="h6 mb-0">Transactions</h2></div>
            @if ($transactions->isEmpty())
                <div class="ws-empty"><i class="fa-solid fa-receipt d-block"></i>No payments were received on this day.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Time</th><th>Receipt</th><th>Order</th><th>Customer</th><th>Method</th><th class="text-end">Amount</th><th>Taken by</th></tr></thead>
                        <tbody>
                        @foreach ($transactions as $p)
                            <tr>
                                <td class="text-nowrap">{{ $p->paid_at->format('g:i A') }}</td>
                                <td>{{ $p->receipt_number }}</td>
                                <td>{{ $p->order->order_number }}</td>
                                <td>{{ $p->order->customer->name }}</td>
                                <td>{{ $p->method === 'gcash' ? 'GCash' : 'Cash' }}</td>
                                <td class="text-end">₱{{ number_format($p->amount, 2) }}</td>
                                <td>{{ $p->user?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr><th colspan="5" class="text-end">Total</th><th class="text-end">₱{{ number_format($transactions->sum('amount'), 2) }}</th><th></th></tr></tfoot>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
@if ($period !== 'daily')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var rows = @json($rows);
    new Chart(document.getElementById('reportChart'), {
        type: 'bar',
        data: {
            labels: rows.map(function (r) { return r.label; }),
            datasets: [{ data: rows.map(function (r) { return r.sales; }), backgroundColor: '#0a5bd3', borderRadius: 4 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return '₱' + Number(c.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 }); } } } },
            scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return '₱' + v.toLocaleString('en-PH'); } } } }
        }
    });
})();
</script>
@endif
@endpush
