(() => {
    const cfg = window.TABLES_CFG;
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const canvas = document.getElementById('canvas');
    const list = document.getElementById('list');
    const modalEl = document.getElementById('tblModal');
    const modal = new bootstrap.Modal(modalEl);
    const form = document.getElementById('tblForm');
    const errBox = document.getElementById('tblErr');
    const saveBtn = document.getElementById('btnSave');
    let tables = cfg.tables.map((t) => ({ ...t, x: +t.x, y: +t.y, w: +t.w, h: +t.h }));
    let selected = null, dirty = false, editing = null, preview = false;

    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
    const api = async (url, method, body) => {
        const r = await fetch(url, { method, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { const e = new Error(j.message || 'Request failed'); e.errors = j.errors; throw e; }
        return j;
    };
    const setDirty = (d) => { dirty = d; saveBtn.disabled = !d; };
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function render() {
        canvas.querySelectorAll('.etbl').forEach((n) => n.remove());
        tables.forEach((t) => {
            const el = document.createElement('button');
            el.type = 'button';
            el.style.setProperty('--p', t.status === 'partial' ? `${Math.round(t.seats_taken / t.capacity * 100)}%` : '0%');
            el.className = `etbl ${t.shape} s-${t.status}${selected === t.id ? ' selected' : ''}`;
            el.dataset.id = t.id;
            el.style.cssText = `left:${t.x}%;top:${t.y}%;width:${t.w}%;aspect-ratio:${t.shape === 'circle' ? '1' : 'auto'};${t.shape === 'circle' ? '' : `height:${t.h}%`}`;
            if (t.shape === 'circle') el.style.height = 'auto';
            el.textContent = t.name;
            el.title = `${t.name} · ${t.capacity} seats · ${cfg.currency} ${Number(t.price).toLocaleString()}`;
            el.addEventListener('pointerdown', (e) => startDrag(e, t, el));
            canvas.appendChild(el);
        });
        document.getElementById('count').textContent = tables.length;
        list.innerHTML = tables.map((t) => `<div class="list-group-item d-flex justify-content-between align-items-center ${selected === t.id ? 'active' : ''}" data-id="${t.id}" role="button">
            <div><strong>${esc(t.name)}</strong><div class="small opacity-75">${t.capacity} seats · ${cfg.currency} ${Number(t.price).toLocaleString()}</div></div>
            <span class="badge text-bg-light text-capitalize">${t.status === 'partial' ? `${t.seats_taken}/${t.capacity} seated` : t.status}</span></div>`).join('') || '<div class="list-group-item text-muted">No tables yet.</div>';
    }

    function startDrag(e, t, el) {
        selected = t.id;
        list.querySelectorAll('.active').forEach((n) => n.classList.remove('active'));
        canvas.querySelectorAll('.selected').forEach((n) => n.classList.remove('selected'));
        el.classList.add('selected');
        if (preview) return;
        e.preventDefault();
        const rect = canvas.getBoundingClientRect();
        const sx = e.clientX, sy = e.clientY, ox = t.x, oy = t.y;
        let moved = false;
        el.setPointerCapture(e.pointerId);
        el.classList.add('dragging');
        const move = (ev) => {
            const dx = ((ev.clientX - sx) / rect.width) * 100, dy = ((ev.clientY - sy) / rect.height) * 100;
            if (Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) > 3) moved = true;
            const elW = (el.offsetWidth / rect.width) * 100, elH = (el.offsetHeight / rect.height) * 100;
            t.x = +clamp(ox + dx, 0, 100 - elW).toFixed(3);
            t.y = +clamp(oy + dy, 0, 100 - elH).toFixed(3);
            el.style.left = t.x + '%'; el.style.top = t.y + '%';
        };
        const up = () => {
            el.classList.remove('dragging');
            el.removeEventListener('pointermove', move);
            el.removeEventListener('pointerup', up);
            el.removeEventListener('pointercancel', up);
            if (moved) setDirty(true); else openEdit(t);
        };
        el.addEventListener('pointermove', move);
        el.addEventListener('pointerup', up);
        el.addEventListener('pointercancel', up);
    }

    function openEdit(t) {
        editing = t;
        errBox.classList.add('d-none');
        document.getElementById('tblTitle').textContent = t ? `Edit table ${t.name}` : 'Add table';
        document.getElementById('tblDelete').classList.toggle('d-none', !t);
        const d = t || { name: '', shape: 'circle', capacity: 10, price: '', w: 6, h: 6, status: 'available' };
        form.elements.name.value = d.name; form.elements.shape.value = d.shape; form.elements.capacity.value = d.capacity;
        form.elements.price.value = d.price; form.elements.width_percent.value = d.w; form.elements.height_percent.value = d.h;
        form.elements.is_enabled.checked = t ? t.status !== 'disabled' || false : true;
        if (t) form.elements.is_enabled.checked = t.is_enabled !== undefined ? !!t.is_enabled : t.status !== 'disabled';
        modal.show();
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = form.elements;
        const body = { name: f.name.value.trim(), shape: f.shape.value, capacity: +f.capacity.value, price: +f.price.value,
            width_percent: +f.width_percent.value, height_percent: +f.height_percent.value, is_enabled: f.is_enabled.checked };
        try {
            const res = editing
                ? await api(`${cfg.urls.base}/${editing.id}`, 'PUT', { ...body, x_percent: editing.x, y_percent: editing.y })
                : await api(cfg.urls.store, 'POST', body);
            const t = { ...res.table, x: +res.table.x, y: +res.table.y, w: +res.table.w, h: +res.table.h };
            const i = tables.findIndex((x) => x.id === t.id);
            if (i >= 0) tables[i] = t; else tables.push(t);
            selected = t.id;
            modal.hide(); render();
            adminToast('success', res.message);
        } catch (err) {
            errBox.textContent = err.errors ? Object.values(err.errors).flat().join(' ') : err.message;
            errBox.classList.remove('d-none');
        }
    });

    document.getElementById('tblDelete').addEventListener('click', async () => {
        const ok = await Swal.fire({ title: `Delete table ${editing.name}?`, text: 'Tables with booking history cannot be deleted – disable them instead.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Delete' });
        if (!ok.isConfirmed) return;
        try {
            const res = await api(`${cfg.urls.base}/${editing.id}`, 'DELETE');
            tables = tables.filter((x) => x.id !== editing.id); selected = null;
            modal.hide(); render(); adminToast('success', res.message);
        } catch (err) { errBox.textContent = err.message; errBox.classList.remove('d-none'); }
    });

    saveBtn.addEventListener('click', async () => {
        try {
            const res = await api(cfg.urls.layout, 'POST', { positions: tables.map((t) => ({ id: t.id, x_percent: t.x, y_percent: t.y })) });
            setDirty(false); adminToast('success', res.message);
        } catch (err) { adminToast('error', err.message); }
    });

    document.getElementById('btnAdd').addEventListener('click', () => openEdit(null));
    document.getElementById('btnPreview').addEventListener('click', (e) => {
        preview = !preview;
        canvas.classList.toggle('preview-mode', preview);
        e.currentTarget.classList.toggle('active', preview);
        document.getElementById('hint').textContent = preview ? 'Preview: this is how customers see the plan (dragging disabled).' : 'Tip: select a table to edit it.';
    });
    list.addEventListener('click', (e) => {
        const row = e.target.closest('[data-id]'); if (!row) return;
        const t = tables.find((x) => x.id === +row.dataset.id); selected = t.id; render(); openEdit(t);
    });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    render();
})();
