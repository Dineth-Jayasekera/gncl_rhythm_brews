<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Admin') · {{ \App\Models\Event::current()?->platform_name ?? config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}" rel="stylesheet">
    @stack('head')
</head>

<body>
    @php($admin = auth('admin')->user())
    @php($nav = [
    ['admin.dashboard', 'speedometer2', 'Dashboard'],
    ['admin.bookings', 'journal-check', 'Bookings'],
    ['admin.payments', 'cash-coin', 'Payments'],
    ['admin.checkin', 'qr-code-scan', 'Ticket check-in'],
    ['admin.raffle', 'shuffle', 'Raffle draw'],
    ['admin.categories', 'tags', 'Ticket categories'],
    ['admin.tables', 'grid-3x3-gap', 'Tables & seating'],
    ['admin.event', 'sliders', 'Event settings'],
    ['admin.email', 'envelope-at', 'Email settings'],
    ['admin.activity', 'clock-history', 'Activity log'],
    ])
    <div class="admin-shell" id="shell">
        <aside class="sidebar" id="sidebar" aria-label="Main navigation">
            <div class="brand"><i class="bi bi-music-note-beamed"></i><span class="label">Ticketing Admin</span></div>
            <nav>
                @foreach($nav as [$route, $icon, $label])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($route) || (request()->routeIs($route.'.*')) ? 'active' : '' }}" title="{{ $label }}">
                    <i class="bi bi-{{ $icon }}"></i><span class="label">{{ $label }}</span>
                </a>
                @endforeach
            </nav>
            <a class="view-site" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span class="label">View public site</span></a>
        </aside>
        <div class="sidebar-backdrop" id="backdrop"></div>

        <div class="main">
            <header class="topbar">
                <button class="btn btn-light btn-sm" id="sidebarToggle" aria-label="Toggle sidebar"><i class="bi bi-list fs-5"></i></button>
                <h1 class="page-title">@yield('title')</h1>
                <div class="ms-auto dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i>{{ $admin->name }}</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#pwModal"><i class="bi bi-key me-2"></i>Change password</button></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button></form>
                        </li>
                    </ul>
                </div>
            </header>

            <div class="content">@yield('content')</div>
        </div>
    </div>

    <div class="modal fade" id="pwModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="post" action="{{ route('admin.password') }}">@csrf
                <div class="modal-header">
                    <h5 class="modal-title">Change password</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                    <div class="mb-3"><label class="form-label">New password (min 10 characters)</label><input type="password" name="password" class="form-control" minlength="10" required autocomplete="new-password"></div>
                    <div><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" minlength="10" required autocomplete="new-password"></div>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Update password</button></div>
            </form>
        </div>
    </div>

    <script>
        window.FLASH = @json(['success' => session('success'), 'error' => session('error'), 'errors' => $errors - > all()]);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
    @stack('scripts')
</body>

</html>