<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $event->title ?? config('app.name'))</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($event->description ?? ''), 150) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/customer.css') }}?v={{ filemtime(public_path('css/customer.css')) }}" rel="stylesheet">
    @stack('head')
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav fixed-top" id="siteNav">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <i class="bi bi-music-note-beamed me-2"></i>{{ $event->platform_name }}
        </a>
        <a href="{{ route('book') }}" class="btn btn-gold btn-sm ms-auto">Book Now</a>
    </div>
</nav>

<main>@yield('content')</main>

<footer class="site-footer">
    <div class="container text-center">
        <p class="mb-1 fw-semibold">{{ $event->platform_name }}</p>
        @if($event->contact_email || $event->contact_phone)
            <p class="small mb-1">
                @if($event->contact_phone)<i class="bi bi-telephone me-1"></i>{{ $event->contact_phone }}@endif
                @if($event->contact_email)<span class="mx-2">·</span><i class="bi bi-envelope me-1"></i><a href="mailto:{{ $event->contact_email }}">{{ $event->contact_email }}</a>@endif
            </p>
        @endif
        <p class="small text-muted-soft mb-0">&copy; {{ date('Y') }} {{ $event->platform_name }}. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@stack('scripts')
</body>
</html>
