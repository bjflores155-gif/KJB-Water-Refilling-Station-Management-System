@extends('layouts.app')
@section('title', 'Record payment')

@section('content')
<div class="ws-card" style="max-width:820px">
    <div class="ws-card-head"><h2 class="h6 mb-0">Payment details</h2></div>
    @if ($orders->isEmpty())
        <div class="ws-empty"><i class="fa-solid fa-circle-check d-block"></i>Every active order is fully paid. There is nothing to record.</div>
    @else
    <form method="POST" action="{{ route('payments.store') }}" class="ws-card-body" id="paymentForm" novalidate>
        @csrf
        <input type="hidden" name="submission_token" value="{{ old('submission_token', $token) }}">

        <div class="mb-3">
            <label for="order_id" class="form-label fw-semibold">Order</label>
            <select name="order_id" id="order_id" class="form-select @error('order_id') is-invalid @enderror" required>
                <option value="">Choose an order</option>
                @foreach ($orders as $o)
                    <option value="{{ $o['id'] }}" @selected((string) old('order_id', $selected) === (string) $o['id'])>{{ $o['number'] }} - {{ $o['customer'] }}</option>
                @endforeach
            </select>
            @error('order_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="row g-2 mb-3 text-center" id="summary">
            <div class="col-4"><div class="p-2 rounded" style="background:var(--ws-accent-soft)"><div class="small text-secondary">Order total</div><div class="fw-bold" id="sumTotal">₱0.00</div></div></div>
            <div class="col-4"><div class="p-2 rounded" style="background:var(--ws-accent-soft)"><div class="small text-secondary">Already paid</div><div class="fw-bold" id="sumPaid">₱0.00</div></div></div>
            <div class="col-4"><div class="p-2 rounded" style="background:var(--ws-accent)"><div class="small text-secondary">Balance</div><div class="fw-bold" id="sumBalance">₱0.00</div></div></div>
        </div>

        <div class="mb-3">
            <div class="form-label fw-semibold">Payment method</div>
            <div class="btn-group w-100" role="group" aria-label="Payment method">
                <input type="radio" class="btn-check" name="method" id="m_cash" value="cash" {{ old('method', 'cash') === 'cash' ? 'checked' : '' }}>
                <label class="btn btn-outline-primary" for="m_cash"><i class="fa-solid fa-money-bill-wave me-1"></i> Cash</label>
                <input type="radio" class="btn-check" name="method" id="m_gcash" value="gcash" {{ old('method') === 'gcash' ? 'checked' : '' }}>
                <label class="btn btn-outline-primary" for="m_gcash"><i class="fa-solid fa-mobile-screen me-1"></i> GCash</label>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="amount" class="form-label fw-semibold">Amount to pay (₱)</label>
                <input type="number" name="amount" id="amount" step="0.01" min="0.01" value="{{ old('amount') }}"
                       class="form-control form-control-lg @error('amount') is-invalid @enderror" required>
                @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Pay part of the balance or all of it.</div>
            </div>
            <div class="col-md-6" id="cashBlock">
                <label for="amount_tendered" class="form-label fw-semibold">Cash received (₱)</label>
                <input type="number" name="amount_tendered" id="amount_tendered" step="0.01" min="0" value="{{ old('amount_tendered') }}"
                       class="form-control form-control-lg @error('amount_tendered') is-invalid @enderror">
                @error('amount_tendered') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Change: <strong id="changeOut">₱0.00</strong></div>
            </div>
            <div class="col-md-6 d-none" id="gcashBlock">
                <label for="reference_number" class="form-label fw-semibold">GCash reference number</label>
                <input type="text" name="reference_number" id="reference_number" maxlength="60" value="{{ old('reference_number') }}"
                       class="form-control form-control-lg @error('reference_number') is-invalid @enderror">
                @error('reference_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-success btn-lg">Save payment</button>
            <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
        </div>
    </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var orders = @json($orders);
    var sel = document.getElementById('order_id');
    if (!sel) return;
    var amount = document.getElementById('amount');
    var tendered = document.getElementById('amount_tendered');
    var peso = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var current = function () { return orders.find(function (o) { return String(o.id) === String(sel.value); }); };

    function showOrder(fill) {
        var o = current();
        document.getElementById('sumTotal').textContent = peso(o ? o.total : 0);
        document.getElementById('sumPaid').textContent = peso(o ? o.paid : 0);
        document.getElementById('sumBalance').textContent = peso(o ? o.balance : 0);
        if (o && fill) { amount.value = o.balance.toFixed(2); }
        change();
    }
    function change() {
        var a = parseFloat(amount.value) || 0, t = parseFloat(tendered.value);
        document.getElementById('changeOut').textContent = peso(isNaN(t) ? 0 : Math.max(0, t - a));
    }
    function method() {
        var gcash = document.getElementById('m_gcash').checked;
        document.getElementById('gcashBlock').classList.toggle('d-none', !gcash);
        document.getElementById('cashBlock').classList.toggle('d-none', gcash);
    }

    sel.addEventListener('change', function () { showOrder(true); });
    amount.addEventListener('input', change);
    tendered.addEventListener('input', change);
    document.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', method); });
    method();
    showOrder(!amount.value);

    document.getElementById('paymentForm').addEventListener('submit', function (e) {
        var o = current(), a = parseFloat(amount.value) || 0, cash = document.getElementById('m_cash').checked, t = parseFloat(tendered.value);
        var msg = null;
        if (!o) msg = 'Choose an order.';
        else if (a <= 0) msg = 'Enter the amount to pay.';
        else if (a > o.balance + 0.001) msg = 'The amount is more than the balance of ' + peso(o.balance) + '.';
        else if (cash && !isNaN(t) && t < a) msg = 'Cash received is less than the amount being paid.';
        else if (!cash && !document.getElementById('reference_number').value.trim()) msg = 'Enter the GCash reference number.';
        if (msg) { e.preventDefault(); e.stopImmediatePropagation(); alert(msg); }
    }, true);
})();
</script>
@endpush
