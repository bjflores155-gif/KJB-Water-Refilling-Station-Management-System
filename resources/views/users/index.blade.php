@extends('layouts.app')
@section('title', 'Users')

@section('content')
    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2 flex-grow-1 flex-wrap" role="search">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="Search name, email or phone" aria-label="Search users">
                <select name="role" class="form-select" style="max-width:150px" aria-label="Role">
                    <option value="">Any role</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="employee" @selected(request('role') === 'employee')>Employee</option>
                </select>
                <select name="status" class="form-select" style="max-width:150px" aria-label="Status">
                    <option value="">Any status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="disabled" @selected(request('status') === 'disabled')>Disabled</option>
                </select>
                <button class="btn btn-primary" type="submit">Filter</button>
                @if (request()->hasAny(['q', 'role', 'status']))<a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Clear</a>@endif
            </form>
            <a href="{{ route('users.create') }}" class="btn btn-primary ms-auto"><i class="fa-solid fa-plus me-1"></i> Add user</a>
        </div>

        @if ($users->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-user-gear d-block"></i>No users match.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td class="fw-semibold">{{ $u->name }} @if ($u->id === auth()->id())<span class="badge text-bg-light border">You</span>@endif</td>
                            <td>{{ $u->email }}</td>
                            <td>{{ $u->phone ?: '-' }}</td>
                            <td><span class="badge text-bg-{{ $u->role === 'admin' ? 'primary' : 'secondary' }}">{{ ucfirst($u->role) }}</span></td>
                            <td><span class="badge text-bg-{{ $u->is_active ? 'success' : 'danger' }}">{{ $u->is_active ? 'Active' : 'Disabled' }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" data-confirm="Delete {{ $u->name }}'s account? This can't be undone.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())<div class="ws-card-body border-top">{{ $users->links('pagination::bootstrap-5') }}</div>@endif
        @endif
    </div>
@endsection
