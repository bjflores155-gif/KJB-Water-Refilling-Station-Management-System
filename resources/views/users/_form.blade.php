@php $u = $user ?? null; @endphp
<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">Full name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $u?->name) }}" maxlength="120" class="form-control @error('name') is-invalid @enderror" required autofocus>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email (used to sign in)</label>
        <input type="email" id="email" name="email" value="{{ old('email', $u?->email) }}" maxlength="150" class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Phone <span class="text-secondary fw-normal">(optional)</span></label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $u?->phone) }}" maxlength="30" class="form-control @error('phone') is-invalid @enderror">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="role" class="form-label fw-semibold">Role</label>
        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
            <option value="employee" @selected(old('role', $u?->role ?? 'employee') === 'employee')>Employee</option>
            <option value="admin" @selected(old('role', $u?->role) === 'admin')>Admin</option>
        </select>
        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="password" class="form-label fw-semibold">{{ $u ? 'New password' : 'Password' }}@if ($u) <span class="text-secondary fw-normal">(leave blank to keep the current one)</span>@endif</label>
        <input type="password" id="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" {{ $u ? '' : 'required' }}>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">At least 8 characters.</div>
    </div>
    <div class="col-md-6">
        <label for="password_confirmation" class="form-label fw-semibold">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control">
    </div>
    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', $u?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Account is active (can sign in)</label>
        </div>
    </div>
</div>
