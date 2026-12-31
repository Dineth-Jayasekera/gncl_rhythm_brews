@extends('layouts.admin')
@section('title', 'Ticket categories')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Define the categories customers can buy individually.</p>
    <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="create"><i class="bi bi-plus-lg me-1"></i>New category</button>
</div>

<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Name</th><th>Description</th><th>Price</th><th>Quantity</th><th>Sold / held</th><th>Available</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($categories as $c)
        @php($sold = $c->soldCount())
        <tr>
            <td><strong>{{ $c->name }}</strong></td><td class="text-muted">{{ \Illuminate\Support\Str::limit($c->description, 50) }}</td>
            <td>{{ $event->money($c->price) }}</td><td>{{ $c->quantity }}</td><td>{{ $sold }}</td><td>{{ max(0, $c->quantity - $sold) }}</td>
            <td>@if($c->is_active)<span class="badge text-bg-success">Active</span>@else<span class="badge text-bg-secondary">Disabled</span>@endif</td>
            <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="edit"
                    data-action="{{ route('admin.categories.update', $c) }}" data-json="{{ json_encode($c->only(['name', 'description', 'price', 'quantity', 'sort_order', 'is_active'])) }}"><i class="bi bi-pencil"></i></button>
                <form class="d-inline" method="post" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Delete category '{{ $c->name }}'?" data-danger="1" data-button="Delete">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" @disabled($c->bookingItems()->exists()) title="{{ $c->bookingItems()->exists() ? 'Used by bookings – disable instead' : 'Delete' }}"><i class="bi bi-trash"></i></button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No categories yet.</td></tr>
    @endforelse
    </tbody></table></div></div>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" method="post" id="catForm">@csrf <span id="methodSlot"></span>
    <div class="modal-header"><h5 class="modal-title" id="catTitle">New category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" required maxlength="120" placeholder="e.g. VIP Ticket"></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2" maxlength="1000"></textarea></div>
        <div class="col-md-4"><label class="form-label">Price ({{ $event->currency }})</label><input type="number" step="0.01" min="0" class="form-control" name="price" required></div>
        <div class="col-md-4"><label class="form-label">Quantity</label><input type="number" min="0" class="form-control" name="quantity" required></div>
        <div class="col-md-4"><label class="form-label">Sort order</label><input type="number" min="0" class="form-control" name="sort_order" value="0"></div>
        <div class="col-12 form-check form-switch ms-2"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="catActive" checked><label class="form-check-label" for="catActive">Enabled for booking</label></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
</form></div></div>
@endsection

@push('scripts')
<script>
document.getElementById('catModal').addEventListener('show.bs.modal', (e) => {
    const t = e.relatedTarget, f = document.getElementById('catForm');
    const edit = t.dataset.mode === 'edit';
    f.reset();
    f.action = edit ? t.dataset.action : @json(route('admin.categories.store'));
    document.getElementById('methodSlot').innerHTML = edit ? '<input type="hidden" name="_method" value="PUT">' : '';
    document.getElementById('catTitle').textContent = edit ? 'Edit category' : 'New category';
    if (edit) {
        const d = JSON.parse(t.dataset.json);
        for (const k of ['name', 'description', 'price', 'quantity', 'sort_order']) f.elements[k].value = d[k] ?? '';
        document.getElementById('catActive').checked = !!d.is_active;
    }
});
</script>
@endpush
