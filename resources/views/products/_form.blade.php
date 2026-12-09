@php $p = $product ?? null; @endphp
<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label fw-semibold">Product name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $p?->name) }}" maxlength="120"
               class="form-control @error('name') is-invalid @enderror" required autofocus>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="price" class="form-label fw-semibold">Price (₱)</label>
        <input type="number" id="price" name="price" value="{{ old('price', $p?->price) }}" step="0.01" min="0.01"
               class="form-control @error('price') is-invalid @enderror" required>
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label fw-semibold">Description <span class="text-secondary fw-normal">(optional)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="500"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $p?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if (! $p)
        <div class="col-md-6">
            <label for="initial_stock" class="form-label fw-semibold">Filled stock on hand</label>
            <input type="number" id="initial_stock" name="initial_stock" value="{{ old('initial_stock', 0) }}" min="0" step="1"
                   class="form-control @error('initial_stock') is-invalid @enderror" required>
            @error('initial_stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="low_stock_threshold" class="form-label fw-semibold">Warn me when stock reaches</label>
            <input type="number" id="low_stock_threshold" name="low_stock_threshold" value="{{ old('low_stock_threshold', 10) }}" min="0" step="1"
                   class="form-control @error('low_stock_threshold') is-invalid @enderror" required>
            @error('low_stock_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @else
        <div class="col-12">
            <div class="small text-secondary">
                Stock on hand: <strong>{{ $p->stock?->quantity ?? 0 }}</strong>. Stock changes are recorded in Inventory.
            </div>
        </div>
    @endif

    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                   {{ old('is_active', $p?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Available for new orders</label>
        </div>
    </div>
</div>
