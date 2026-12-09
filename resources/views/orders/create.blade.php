@extends('layouts.app')
@section('title', 'New order')

@section('content')
@php
    $selectedCustomer = old('customer_id', request('customer'));
    $oldItems = old('items', [['product_id' => '', 'quantity' => 1]]);
@endphp
<form method="POST" action="{{ route('orders.store') }}" id="orderForm" novalidate>
    @csrf
    <input type="hidden" name="submission_token" value="{{ old('submission_token', $token) }}">

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ws-card mb-3">
                <div class="ws-card-head"><h2 class="h6 mb-0">Customer</h2></div>
                <div class="ws-card-body">
                    <label for="customer_id" class="form-label fw-semibold">Who is ordering?</label>
                    <div class="input-group">
                        <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                            <option value="">Choose a customer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" data-address="{{ $customer->address }}" @selected((string) $selectedCustomer === (string) $customer->id)>
                                    {{ $customer->name }} - {{ $customer->phone }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCustomer">
                            <i class="fa-solid fa-user-plus me-1"></i> New customer
                        </button>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="ws-card">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Products</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="addRow"><i class="fa-solid fa-plus me-1"></i> Add product</button>
                </div>
                @error('items') <div class="px-3 pt-3"><div class="alert alert-danger mb-0">{{ $message }}</div></div> @enderror
                @foreach ($errors->get('items.*') as $messages)
                    @foreach ($messages as $message)
                        <div class="px-3 pt-3"><div class="alert alert-danger mb-0">{{ $message }}</div></div>
                    @endforeach
                @endforeach
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Product</th><th>Quantity</th><th class="text-end">Price</th><th class="text-end">Subtotal</th><th></th></tr></thead>
                        <tbody id="itemRows"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ws-card mb-3">
                <div class="ws-card-head"><h2 class="h6 mb-0">Pickup or delivery</h2></div>
                <div class="ws-card-body">
                    <div class="btn-group w-100 mb-3" role="group" aria-label="Pickup or delivery">
                        <input type="radio" class="btn-check" name="fulfillment_type" id="ft_pickup" value="pickup" {{ old('fulfillment_type', 'pickup') === 'pickup' ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary" for="ft_pickup"><i class="fa-solid fa-store me-1"></i> Pickup</label>
                        <input type="radio" class="btn-check" name="fulfillment_type" id="ft_delivery" value="delivery" {{ old('fulfillment_type') === 'delivery' ? 'checked' : '' }}>
                        <label class="btn btn-outline-primary" for="ft_delivery"><i class="fa-solid fa-truck-fast me-1"></i> Delivery</label>
                    </div>
                    <div id="addressBlock" class="d-none">
                        <label for="delivery_address" class="form-label fw-semibold">Delivery address</label>
                        <textarea name="delivery_address" id="delivery_address" rows="3" maxlength="500"
                                  class="form-control @error('delivery_address') is-invalid @enderror">{{ old('delivery_address') }}</textarea>
                        @error('delivery_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="ws-card mb-3">
                <div class="ws-card-body">
                    <label for="notes" class="form-label fw-semibold">Notes <span class="text-secondary fw-normal">(optional)</span></label>
                    <textarea name="notes" id="notes" rows="2" maxlength="500" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="ws-card">
                <div class="ws-card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold">Order total</span>
                        <span class="ws-stat-value" id="orderTotal">₱0.00</span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Create order</button>
                    <a href="{{ route('orders.index') }}" class="btn btn-link w-100 mt-1">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="quickCustomer" tabindex="-1" aria-labelledby="quickCustomerTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="quickCustomerTitle">New customer</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickCustomerForm" action="{{ route('customers.store') }}" novalidate>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="qcErrors"></div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qc_name">Full name</label>
                        <input type="text" class="form-control" id="qc_name" name="name" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qc_phone">Phone number</label>
                        <input type="text" class="form-control" id="qc_phone" name="phone" maxlength="30" placeholder="0917 123 4567" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="qc_address">Address</label>
                        <textarea class="form-control" id="qc_address" name="address" rows="2" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="qcSave">Save customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var products = @json($products);
    var oldItems = @json(array_values($oldItems));
    var body = document.getElementById('itemRows');
    var rowIndex = 0;

    function peso(n) {
        return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function findProduct(id) {
        return products.find(function (p) { return String(p.id) === String(id); });
    }

    function addRow(productId, qty) {
        var idx = rowIndex++;
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td style="min-width:220px"><select name="items[' + idx + '][product_id]" class="form-select item-product" required>' +
            '<option value="">Choose a product</option></select><div class="small text-danger item-warn"></div></td>' +
            '<td style="width:130px"><input type="number" min="1" max="1000" step="1" name="items[' + idx + '][quantity]" class="form-control item-qty" required></td>' +
            '<td class="text-end item-price text-nowrap">₱0.00</td>' +
            '<td class="text-end fw-semibold item-sub text-nowrap">₱0.00</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger item-remove" aria-label="Remove row"><i class="fa-solid fa-xmark"></i></button></td>';

        var sel = tr.querySelector('select');
        products.forEach(function (p) {
            var o = document.createElement('option');
            o.value = p.id;
            o.textContent = p.name + ' (' + p.stock + ' in stock)';
            if (String(p.id) === String(productId)) o.selected = true;
            sel.appendChild(o);
        });
        tr.querySelector('.item-qty').value = qty || 1;
        body.appendChild(tr);
        recalc();
    }

    function recalc() {
        var total = 0;
        body.querySelectorAll('tr').forEach(function (tr) {
            var p = findProduct(tr.querySelector('.item-product').value);
            var qtyInput = tr.querySelector('.item-qty');
            var qty = parseInt(qtyInput.value, 10) || 0;
            var warn = tr.querySelector('.item-warn');
            var price = p ? p.price : 0;
            var sub = price * qty;
            total += sub;
            tr.querySelector('.item-price').textContent = peso(price);
            tr.querySelector('.item-sub').textContent = peso(sub);
            if (p && qty > p.stock) {
                warn.textContent = 'Only ' + p.stock + ' in stock.';
                qtyInput.classList.add('is-invalid');
            } else {
                warn.textContent = '';
                qtyInput.classList.remove('is-invalid');
            }
        });
        document.getElementById('orderTotal').textContent = peso(total);
    }

    body.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    body.addEventListener('click', function (e) {
        var btn = e.target.closest('.item-remove');
        if (!btn) return;
        if (body.querySelectorAll('tr').length > 1) {
            btn.closest('tr').remove();
            recalc();
        }
    });
    document.getElementById('addRow').addEventListener('click', function () { addRow('', 1); });
    oldItems.forEach(function (it) { addRow(it.product_id || '', it.quantity || 1); });

    // Pickup or delivery
    var addressBlock = document.getElementById('addressBlock');
    var addressInput = document.getElementById('delivery_address');
    var customerSelect = document.getElementById('customer_id');
    function syncType() {
        var delivery = document.getElementById('ft_delivery').checked;
        addressBlock.classList.toggle('d-none', !delivery);
        addressInput.required = delivery;
    }
    function fillAddress() {
        var opt = customerSelect.options[customerSelect.selectedIndex];
        if (opt && opt.dataset.address && !addressInput.value.trim()) {
            addressInput.value = opt.dataset.address;
        }
    }
    document.querySelectorAll('input[name=fulfillment_type]').forEach(function (r) {
        r.addEventListener('change', function () { syncType(); fillAddress(); });
    });
    customerSelect.addEventListener('change', fillAddress);
    syncType();

    // Quick add customer
    var qcForm = document.getElementById('quickCustomerForm');
    var qcErrors = document.getElementById('qcErrors');
    qcForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('qcSave');
        btn.disabled = true;
        qcErrors.classList.add('d-none');
        fetch(qcForm.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
            },
            body: new FormData(qcForm)
        }).then(function (res) {
            return res.json().then(function (data) { return { ok: res.ok, data: data }; });
        }).then(function (r) {
            btn.disabled = false;
            if (!r.ok) {
                var msgs = r.data.errors ? [].concat.apply([], Object.values(r.data.errors)) : [r.data.message || 'Could not save the customer.'];
                qcErrors.textContent = msgs.join(' ');
                qcErrors.classList.remove('d-none');
                return;
            }
            var c = r.data;
            var o = document.createElement('option');
            o.value = c.id;
            o.textContent = c.name + ' - ' + c.phone;
            o.dataset.address = c.address || '';
            customerSelect.appendChild(o);
            customerSelect.value = c.id;
            bootstrap.Modal.getInstance(document.getElementById('quickCustomer')).hide();
            qcForm.reset();
            fillAddress();
        }).catch(function () {
            btn.disabled = false;
            qcErrors.textContent = 'Could not reach the server. Try again.';
            qcErrors.classList.remove('d-none');
        });
    });

    // Block the submit if the server-side rules would obviously fail
    document.getElementById('orderForm').addEventListener('submit', function (e) {
        var ok = customerSelect.value !== '';
        body.querySelectorAll('tr').forEach(function (tr) {
            if (!tr.querySelector('.item-product').value) ok = false;
        });
        if (!ok) {
            e.preventDefault();
            e.stopImmediatePropagation();
            alert('Choose a customer and a product on every row.');
        }
    }, true);
})();
</script>
@endpush
