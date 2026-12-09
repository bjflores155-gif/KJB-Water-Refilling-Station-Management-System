@extends('layouts.app')
@section('title', 'Update stock')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="ws-card">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">{{ $inventory->name }}</h2>
                    <span class="ms-auto">On hand: <strong>{{ number_format($inventory->quantity) }}</strong></span>
                </div>
                <form method="POST" action="{{ route('inventory.adjust.store', $inventory) }}" class="ws-card-body" id="adjustForm">
                    @csrf
                    <div class="mb-3">
                        <div class="form-label fw-semibold">What happened?</div>
                        @php $action = old('action', 'add'); @endphp
                        <div class="d-grid gap-2">
                            <div class="form-check border rounded p-2 ps-5">
                                <input class="form-check-input" type="radio" name="action" id="a_add" value="add" {{ $action === 'add' ? 'checked' : '' }}>
                                <label class="form-check-label d-block" for="a_add"><strong>Add stock</strong><br><span class="small text-secondary">New filled containers, bottles or a delivery from a supplier.</span></label>
                            </div>
                            <div class="form-check border rounded p-2 ps-5">
                                <input class="form-check-input" type="radio" name="action" id="a_remove" value="remove" {{ $action === 'remove' ? 'checked' : '' }}>
                                <label class="form-check-label d-block" for="a_remove"><strong>Remove stock</strong><br><span class="small text-secondary">Spoiled, broken or lost items.</span></label>
                            </div>
                            <div class="form-check border rounded p-2 ps-5">
                                <input class="form-check-input" type="radio" name="action" id="a_set" value="set" {{ $action === 'set' ? 'checked' : '' }}>
                                <label class="form-check-label d-block" for="a_set"><strong>Set to a counted amount</strong><br><span class="small text-secondary">After a physical count. Enter the total you counted.</span></label>
                            </div>
                        </div>
                        @error('action') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label fw-semibold" id="qtyLabel">Quantity</label>
                            <input type="number" name="quantity" id="quantity" min="0" step="1" value="{{ old('quantity') }}"
                                   class="form-control form-control-lg @error('quantity') is-invalid @enderror" required>
                            @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="notes" class="form-label fw-semibold">Reason <span class="text-secondary fw-normal" id="notesHint">(optional)</span></label>
                            <input type="text" name="notes" id="notes" maxlength="255" value="{{ old('notes') }}"
                                   class="form-control form-control-lg @error('notes') is-invalid @enderror">
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        @if (auth()->user()->isAdmin())
            <div class="col-lg-4">
                <div class="ws-card">
                    <div class="ws-card-head"><h2 class="h6 mb-0">Low-stock limit</h2></div>
                    <form method="POST" action="{{ route('inventory.threshold', $inventory) }}" class="ws-card-body">
                        @csrf @method('PATCH')
                        <label for="low_stock_threshold" class="form-label fw-semibold">Warn me at or below</label>
                        <input type="number" name="low_stock_threshold" id="low_stock_threshold" min="0" step="1"
                               value="{{ old('low_stock_threshold', $inventory->low_stock_threshold) }}"
                               class="form-control @error('low_stock_threshold') is-invalid @enderror" required>
                        @error('low_stock_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-outline-primary mt-3">Save limit</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(function () {
    function sync() {
        var a = document.querySelector('input[name=action]:checked').value;
        document.getElementById('qtyLabel').textContent = a === 'set' ? 'Counted total' : 'Quantity';
        document.getElementById('notesHint').textContent = a === 'add' ? '(optional)' : '(required)';
    }
    document.querySelectorAll('input[name=action]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
@endpush
