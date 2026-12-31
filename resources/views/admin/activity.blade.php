@extends('layouts.admin')
@section('title', 'Activity log')

@section('content')
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
    @forelse($logs as $l)<tr><td class="text-nowrap">{{ $l->created_at->format('d M Y H:i:s') }}</td><td>{{ $l->admin?->name ?? '—' }}</td>
        <td><code>{{ $l->action }}</code></td><td>{{ $l->description }}</td><td class="text-muted">{{ $l->ip_address }}</td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4">No activity yet.</td></tr>@endforelse
    </tbody></table></div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
