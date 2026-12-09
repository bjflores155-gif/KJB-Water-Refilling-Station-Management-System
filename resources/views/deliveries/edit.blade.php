@extends('layouts.app')
@section('title', 'Assign delivery')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="ws-card">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Delivery for {{ $delivery->order->order_number }}</h2>
                    <span class="badge text-bg-{{ $delivery->status_badge }} ms-auto">{{ $delivery->status_label }}</span>
                </div>
                <form method="POST" action="{{ route('deliveries.update', $delivery) }}" class="ws-card-body">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="delivery_person_id" class="form-label fw-semibold">Delivery staff</label>
                            <select name="delivery_person_id" id="delivery_person_id" class="form-select @error('delivery_person_id') is-invalid @enderror">
                                <option value="">Not assigned</option>
                                @foreach ($staff as $person)
                                    <option value="{{ $person->id }}" @selected((string) old('delivery_person_id', $delivery->delivery_person_id) === (string) $person->id)>
                                        {{ $person->name }} ({{ $person->role }})
                                    </option>
                                @endforeach
                            </select>
                            @error('delivery_person_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="scheduled_at" class="form-label fw-semibold">Scheduled for</label>
                            <input type="datetime-local" name="scheduled_at" id="scheduled_at"
                                   value="{{ old('scheduled_at', $delivery->scheduled_at?->format('Y-m-d\TH:i')) }}"
                                   class="form-control @error('scheduled_at') is-invalid @enderror">
                            @error('scheduled_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold">Delivery address</label>
                            <textarea name="address" id="address" rows="3" maxlength="500" class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $delivery->address) }}</textarea>
                            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label fw-semibold">Notes <span class="text-secondary fw-normal">(optional)</span></label>
                            <textarea name="notes" id="notes" rows="2" maxlength="500" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $delivery->notes) }}</textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save delivery</button>
                        <a href="{{ route('deliveries.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="ws-card">
                <div class="ws-card-head"><h2 class="h6 mb-0">Order</h2></div>
                <div class="ws-card-body">
                    <dl class="mb-0">
                        <dt class="small text-secondary fw-normal">Customer</dt>
                        <dd class="fw-semibold">{{ $delivery->order->customer->name }}<br><span class="fw-normal text-secondary">{{ $delivery->order->customer->phone }}</span></dd>
                        <dt class="small text-secondary fw-normal">Total</dt>
                        <dd class="fw-semibold">₱{{ number_format($delivery->order->total_amount, 2) }} <span class="badge text-bg-{{ $delivery->order->payment_badge }}">{{ $delivery->order->payment_label }}</span></dd>
                        <dt class="small text-secondary fw-normal">Order status</dt>
                        <dd class="fw-semibold mb-0">{{ $delivery->order->status_label }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
