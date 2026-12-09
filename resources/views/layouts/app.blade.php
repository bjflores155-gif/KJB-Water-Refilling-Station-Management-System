<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $lowCount = \App\Models\Inventory::lowStock()->count();
    $menu = [
        ['Dashboard', 'fa-gauge-high', 'dashboard', null],
        ['Customers', 'fa-users', 'customers.index', null],
        ['Products', 'fa-bottle-water', 'products.index', null],
        ['Orders', 'fa-clipboard-list', 'orders.index', null],
        ['Deliveries', 'fa-truck-fast', 'deliveries.index', null],
        ['Payments', 'fa-peso-sign', 'payments.index', null],
        ['Inventory', 'fa-boxes-stacked', 'inventory.index', null],
        ['Reports', 'fa-chart-line', 'reports.index', 'admin'],
        ['Users', 'fa-user-gear', 'users.index', 'admin'],
    ];
@endphp
<div class="ws-shell">
    <aside class="offcanvas-lg offcanvas-start ws-aside" tabindex="-1" id="sidebar" aria-label="Main navigation">
        <div class="ws-sidebar">
            <a href="{{ route('dashboard') }}" class="ws-brand">
                <span class="ws-brand-mark"><i class="fa-solid fa-droplet"></i></span>
                <span>
                    <span class="d-block ws-brand-name">{{ config('app.name') }}</span>
                    <span class="d-block ws-brand-sub">Refilling station manager</span>
                </span>
            </a>

            <ul class="ws-nav">
                @foreach ($menu as [$label, $icon, $routeName, $needs])
                    @continue($needs === 'admin' && ! $user->isAdmin())
                    @if ($routeName === 'reports.index')
                        <li class="ws-nav-group">Administration</li>
                    @endif
                    @php
                        $ready = \Illuminate\Support\Facades\Route::has($routeName);
                        $active = $ready && request()->routeIs(\Illuminate\Support\Str::before($routeName, '.').'*');
                    @endphp
                    <li>
                        @if ($ready)
                            <a href="{{ route($routeName) }}" class="{{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
                                <i class="fa-solid {{ $icon }}"></i> {{ $label }}
                                @if ($routeName === 'inventory.index' && $lowCount > 0)
                                    <span class="badge text-bg-danger ms-auto" title="Items at or below their low-stock limit">{{ $lowCount }}</span>
                                @endif
                            </a>
                        @else
                            <a href="#" class="soon" aria-disabled="true" tabindex="-1">
                                <i class="fa-solid {{ $icon }}"></i> {{ $label }} <span class="soon-tag">Soon</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="ws-sidebar-foot">
                Signed in as {{ $user->role === 'admin' ? 'admin' : 'employee' }}
            </div>
        </div>
    </aside>

    <div class="ws-main">
        <header class="ws-topbar">
            <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="ws-page-title">@yield('title', 'Dashboard')</h1>
            <div class="ms-auto dropdown">
                <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="ws-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-block text-start lh-sm">
                        <span class="d-block fw-semibold small">{{ $user->name }}</span>
                        <span class="d-block text-secondary" style="font-size:.75rem">{{ ucfirst($user->role) }}</span>
                    </span>
                    <i class="fa-solid fa-chevron-down small text-secondary"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li class="px-3 py-2 small text-secondary">{{ $user->email }}</li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="ws-content">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Success messages fade out on their own.
    document.querySelectorAll('[data-autohide]').forEach(function (el) {
        setTimeout(function () { bootstrap.Alert.getOrCreateInstance(el).close(); }, 5000);
    });
    // Any form with data-confirm asks before submitting (used for deletes).
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { e.preventDefault(); }
    });
    // Stop double submits: disable the submit button after the first click.
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        e.target.querySelectorAll('button[type=submit]').forEach(function (b) {
            setTimeout(function () { b.disabled = true; }, 0);
        });
    });
</script>
@stack('scripts')
</body>
</html>
