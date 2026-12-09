@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="row g-3 mb-3">
        @foreach ([
            ['Total customers', number_format($customers), 'fa-users'],
            ['Total orders', number_format($orders), 'fa-clipboard-list'],
            ['Pending orders', number_format($pending), 'fa-hourglass-half'],
            ['Completed orders', number_format($completed), 'fa-circle-check'],
            ['Total sales', '₱'.number_format($totalSales, 2), 'fa-peso-sign'],
            ['Sales today', '₱'.number_format($todaySales, 2), 'fa-sun'],
            ['Filled containers available', number_format($filled), 'fa-bottle-water'],
            ['Empty containers', number_format($empty), 'fa-boxes-stacked'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-xl-3">
                <div class="ws-card ws-stat">
                    <span class="ws-stat-icon"><i class="fa-solid {{ $icon }}"></i></span>
                    <div style="min-width:0">
                        <div class="ws-stat-value text-truncate">{{ $value }}</div>
                        <div class="ws-stat-label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <div class="ws-card h-100">
                <div class="ws-card-head"><h2 class="h6 mb-0">Daily sales, last 14 days</h2></div>
                <div class="ws-card-body"><div style="position:relative;height:280px"><canvas id="dailyChart" role="img" aria-label="Bar chart of daily sales for the last 14 days"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ws-card h-100">
                <div class="ws-card-head"><h2 class="h6 mb-0">Monthly sales, last 12 months</h2></div>
                <div class="ws-card-body"><div style="position:relative;height:280px"><canvas id="monthlyChart" role="img" aria-label="Line chart of monthly sales for the last 12 months"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="ws-card h-100">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Recent transactions</h2>
                    <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-primary ms-auto">All orders</a>
                </div>
                @if ($recent->isEmpty())
                    <div class="ws-empty"><i class="fa-solid fa-clipboard-list d-block"></i>No orders yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Order</th><th>Customer</th><th class="text-end">Total</th><th>Status</th><th>Payment</th></tr></thead>
                            <tbody>
                            @foreach ($recent as $order)
                                <tr>
                                    <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a><div class="small text-secondary">{{ $order->created_at->format('M d, g:i A') }}</div></td>
                                    <td>{{ $order->customer->name }}</td>
                                    <td class="text-end">₱{{ number_format($order->total_amount, 2) }}</td>
                                    <td><span class="badge text-bg-{{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                                    <td><span class="badge text-bg-{{ $order->payment_badge }}">{{ $order->payment_label }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ws-card h-100">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Low stock</h2>
                    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Inventory</a>
                </div>
                @if ($lowStock->isEmpty())
                    <div class="ws-empty"><i class="fa-solid fa-circle-check d-block"></i>All stock levels are above their limits.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Item</th><th class="text-end">On hand</th><th class="text-end">Alert at</th></tr></thead>
                            <tbody>
                            @foreach ($lowStock as $row)
                                <tr>
                                    <td><a href="{{ route('inventory.adjust', $row) }}" class="text-decoration-none">{{ $row->name }}</a></td>
                                    <td class="text-end"><span class="badge text-bg-danger">{{ $row->quantity }}</span></td>
                                    <td class="text-end">{{ $row->low_stock_threshold }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var peso = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var opts = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return peso(c.parsed.y); } } } },
        scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return '₱' + v.toLocaleString('en-PH'); } } } }
    };
    new Chart(document.getElementById('dailyChart'), {
        type: 'bar',
        data: { labels: @json($dailyLabels), datasets: [{ data: @json($dailyValues), backgroundColor: '#0a5bd3', borderRadius: 4 }] },
        options: opts
    });
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: { labels: @json($monthlyLabels), datasets: [{ data: @json($monthlyValues), borderColor: '#0a5bd3', backgroundColor: 'rgba(184,240,250,.55)', fill: true, tension: .3, pointRadius: 3 }] },
        options: opts
    });
})();
</script>
@endpush
