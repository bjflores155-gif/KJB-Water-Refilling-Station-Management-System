@php $c = $customer ?? null; @endphp
<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">Full name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $c?->name) }}" maxlength="120"
               class="form-control @error('name') is-invalid @enderror" required autofocus>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Phone number</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $c?->phone) }}" maxlength="30" placeholder="0917 123 4567"
               class="form-control @error('phone') is-invalid @enderror" required>
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email <span class="text-secondary fw-normal">(optional)</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $c?->email) }}" maxlength="150"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label for="address" class="form-label fw-semibold">Address</label>
        <textarea id="address" name="address" rows="3" maxlength="500"
                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $c?->address) }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
