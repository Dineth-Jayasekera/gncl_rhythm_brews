<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Admin sign in</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="{{ asset('css/admin.css') }}" rel="stylesheet"></head>
<body>
<div class="login-wrap">
    <div class="card login-card shadow-lg"><div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="fs-1 text-warning"><i class="bi bi-music-note-beamed"></i></div>
            <h1 class="h4 mb-0">{{ \App\Models\Event::current()?->platform_name ?? 'Ticketing' }}</h1>
            <small class="text-muted">Administrator sign in</small>
        </div>
        @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.login.submit') }}">@csrf
            <div class="mb-3"><label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg" required autofocus autocomplete="username"></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Keep me signed in</label></div>
            <button class="btn btn-primary btn-lg w-100">Sign in</button>
        </form>
    </div></div>
</div>
</body></html>
