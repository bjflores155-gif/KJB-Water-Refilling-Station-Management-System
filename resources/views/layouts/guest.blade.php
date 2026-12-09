<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
<div class="ws-guest">
    <section class="ws-guest-art" aria-hidden="true">
        <span class="ws-ripple r1"></span><span class="ws-ripple r2"></span><span class="ws-ripple r3"></span>
        <div class="d-flex align-items-center gap-3 position-relative">
            <span class="ws-brand-mark"><i class="fa-solid fa-droplet"></i></span>
            <span class="fw-bold fs-5">{{ config('app.name') }}</span>
        </div>
        <div class="position-relative">
            <h2>Every refill, order and peso in one place.</h2>
            <p class="mt-3">Take orders, send out deliveries, watch your containers and close the day with a sales report.</p>
        </div>
    </section>

    <section class="ws-guest-form">
        <div class="ws-guest-card">
            <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
                <span class="ws-brand-mark" style="width:36px;height:36px"><i class="fa-solid fa-droplet"></i></span>
                <span class="fw-bold" style="color:var(--ws-ink)">{{ config('app.name') }}</span>
            </div>
            @include('partials.alerts', ['guest' => true])
            @yield('content')
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
