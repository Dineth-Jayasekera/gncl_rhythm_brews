@extends('layouts.admin')
@section('title', 'Email settings')

@section('content')
<div class="row g-3">
    <div class="col-xl-6">
        <div class="card"><div class="card-header">SMTP configuration</div><div class="card-body">
            <div class="alert alert-info small">Credentials are saved to the server's <code>.env</code> file – never to the database. The password is write-only and is not displayed.</div>
            <form method="post" action="{{ route('admin.email.update') }}" class="row g-3">@csrf @method('PUT')
                <div class="col-md-8"><label class="form-label">SMTP host</label><input class="form-control" name="host" value="{{ old('host', $smtp['host']) }}" required></div>
                <div class="col-md-4"><label class="form-label">Port</label><input type="number" class="form-control" name="port" value="{{ old('port', $smtp['port']) }}" required></div>
                <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" value="{{ old('username', $smtp['username']) }}" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label">Password</label><input type="password" class="form-control" name="password" placeholder="{{ filled($smtp['password']) ? '•••••••• (unchanged)' : 'Not set' }}" autocomplete="new-password"></div>
                <div class="col-md-6"><label class="form-label">Encryption</label>
                    <select class="form-select" name="encryption">@foreach(['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', 'none' => 'None'] as $k => $l)<option value="{{ $k }}" @selected(old('encryption', $smtp['encryption']) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Sender email</label><input type="email" class="form-control" name="from_address" value="{{ old('from_address', $smtp['from_address']) }}" required></div>
                <div class="col-12"><label class="form-label">Sender name</label><input class="form-control" name="from_name" value="{{ old('from_name', $smtp['from_name']) }}" required></div>
                <div class="col-12"><button class="btn btn-primary">Save SMTP settings</button></div>
            </form>
        </div></div>
    </div>
    <div class="col-xl-6">
        <div class="card"><div class="card-header">Send a test email</div><div class="card-body">
            <form method="post" action="{{ route('admin.email.test') }}" class="d-flex gap-2">@csrf
                <input type="email" name="to" class="form-control" placeholder="recipient@example.com" required>
                <button class="btn btn-gold text-nowrap">Send test</button>
            </form>
        </div></div>
    </div>
    <div class="col-12">
        <div class="card"><div class="card-header">Email log</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Date</th><th>To</th><th>Type</th><th>Subject</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($logs as $l)
                    <tr><td class="text-nowrap">{{ $l->created_at->format('d M H:i') }}</td><td>{{ $l->to_email }}</td><td class="text-capitalize">{{ $l->type }}</td><td>{{ $l->subject }}</td>
                        <td><span class="badge {{ ['sent' => 'text-bg-success', 'failed' => 'text-bg-danger', 'queued' => 'text-bg-secondary'][$l->status] }}" @if($l->error) title="{{ $l->error }}" @endif>{{ $l->status }}</span></td></tr>
                @empty<tr><td colspan="5" class="text-center text-muted py-4">No emails sent yet.</td></tr>@endforelse
                </tbody></table></div>
            @if($logs->hasPages())<div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
        </div>
    </div>
</div>
@endsection
