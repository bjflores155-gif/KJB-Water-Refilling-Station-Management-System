@extends('layouts.app')
@section('title', 'Container returns')

@section('content')
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="ws-card">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Record returned containers</h2>
                    @if ($empty)<span class="ms-auto small text-secondary">Empty on hand: <strong>{{ number_format($empty->quantity) }}</strong></span>@endif
                </div>
                <form method="POST" action="{{ route('inventory.returns.store') }}" class="ws-card-body">
                    @csrf
                    <div class="mb-3">
                        <label for="quantity" class="form-label fw-semibold">How many empty containers?</label>
                        <input type="number" name="quantity" id="quantity" min="1" max="1000" step="1" value="{{ old('quantity', 1) }}"
                               class="form-control form-control-lg @error('quantity') is-invalid @enderror" required autofocus>
                        @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="customer_id" class="form-label fw-semibold">Returned by <span class="text-secondary fw-normal">(optional)</span></label>
                        <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                            <option value="">Walk-in or unknown</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected((string) old('customer_id') === (string) $c->id)>{{ $c->name }} - {{ $c->phone }}</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label fw-semibold">Notes <span class="text-secondary fw-normal">(optional)</span></label>
                        <input type="text" name="notes" id="notes" maxlength="200" value="{{ old('notes') }}" class="form-control @error('notes') is-invalid @enderror">
                        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Save return</button>
                    <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Back</a>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="ws-card">
                <div class="ws-card-head"><h2 class="h6 mb-0">Recent returns</h2></div>
                @if ($recent->isEmpty())
                    <div class="ws-empty"><i class="fa-solid fa-rotate-left d-block"></i>No returns recorded yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Date</th><th class="text-end">Qty</th><th>Notes</th><th>By</th></tr></thead>
                            <tbody>
                            @foreach ($recent as $t)
                                <tr>
                                    <td class="text-nowrap">{{ $t->created_at->format('M d, g:i A') }}</td>
                                    <td class="text-end">+{{ $t->quantity }}</td>
                                    <td>{{ $t->notes ?: '-' }}</td>
                                    <td>{{ $t->user?->name ?? '-' }}</td>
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
