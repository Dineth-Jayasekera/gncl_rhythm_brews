@extends('layouts.admin')
@section('title', 'Tables & seating plan')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-header">Seating plan image</div><div class="card-body">
            <form method="post" action="{{ route('admin.tables.plan') }}" enctype="multipart/form-data" class="row g-2 align-items-end">@csrf
                <div class="col-md-5"><label class="form-label small">Image (PNG, JPG, WebP, max 10 MB)</label><input type="file" name="plan" accept=".png,.jpg,.jpeg,.webp,image/*" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small">Name (optional)</label><input name="name" class="form-control" maxlength="100"></div>
                <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i>{{ $plan ? 'Replace plan' : 'Upload plan' }}</button></div>
            </form>
            <div class="form-text">Uploading a new image keeps existing table positions (they are stored as percentages).</div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Legend</div><div class="card-body small d-flex flex-wrap gap-3">
            <span><i class="bi bi-square-fill text-success"></i> Available</span><span><i class="bi bi-square-fill" style="color:#d97706"></i> Pending</span>
            <span><i class="bi bi-square-fill text-danger"></i> Booked</span><span><i class="bi bi-square-fill text-secondary"></i> Disabled</span>
        </div></div>
    </div>
</div>

@if(!$plan)
    <div class="alert alert-info">Upload a seating plan image to start placing tables.</div>
@else
<div class="editor-grid">
    <div class="card"><div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Drag tables to position them</span>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary" id="btnPreview"><i class="bi bi-eye"></i> Preview</button>
            <button class="btn btn-sm btn-outline-primary" id="btnAdd"><i class="bi bi-plus-lg"></i> Add table</button>
            <button class="btn btn-sm btn-gold" id="btnSave" disabled><i class="bi bi-save"></i> Save layout</button>
        </div></div>
        <div class="card-body"><div class="editor-canvas" id="canvas"><img src="{{ $plan->imageUrl() }}" alt="Seating plan" draggable="false"></div>
            <div class="form-text mt-2" id="hint">Tip: select a table to edit it. Positions are saved as percentages so they scale on every screen.</div></div>
    </div>

    <div class="card"><div class="card-header">Tables (<span id="count">0</span>)</div>
        <div class="list-group list-group-flush" id="list" style="max-height:620px;overflow:auto"></div></div>
</div>

<div class="modal fade" id="tblModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="tblForm">
    <div class="modal-header"><h5 class="modal-title" id="tblTitle">Table</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-3">
        <div class="col-6"><label class="form-label">Table number / name</label><input name="name" class="form-control" required maxlength="50"></div>
        <div class="col-6"><label class="form-label">Shape</label><select name="shape" class="form-select"><option value="circle">Circle</option><option value="rectangle">Rectangle</option></select></div>
        <div class="col-6"><label class="form-label">Ticket capacity</label><input type="number" name="capacity" min="1" max="500" value="11" class="form-control" required></div>
        <div class="col-6"><label class="form-label">Price ({{ $event->currency }})</label><input type="number" name="price" min="0" step="0.01" value="66000" class="form-control" required></div>
        <div class="col-6"><label class="form-label">Width (% of plan)</label><input type="number" name="width_percent" min="2" max="40" step="0.5" value="6" class="form-control" required></div>
        <div class="col-6"><label class="form-label">Height (% of plan)</label><input type="number" name="height_percent" min="2" max="40" step="0.5" value="6" class="form-control" required></div>
        <div class="col-12 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" role="switch" name="is_enabled" id="tblEnabled" checked><label class="form-check-label" for="tblEnabled">Enabled for booking</label></div>
        <div class="col-12"><div class="alert alert-danger d-none py-2 mb-0" id="tblErr"></div></div>
    </div>
    <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-outline-danger" id="tblDelete"><i class="bi bi-trash"></i> Delete</button>
        <button class="btn btn-primary">Save table</button>
    </div>
</form></div></div>
@endif
@endsection

@if($plan)
@push('scripts')
<script>
window.TABLES_CFG = { tables: @json($tables), currency: @json($event->currency), urls: {
    store: @json(route('admin.tables.store')), layout: @json(route('admin.tables.layout')), base: @json(url('/admin/tables')) } };
</script>
<script src="{{ asset('js/admin-tables.js') }}"></script>
@endpush
@endif
