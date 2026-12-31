(() => {
    'use strict';

    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let csrf = $('meta[name="csrf-token"]').content;

    const S = {
        step: 0, data: null, email: null, type: null,
        category: null, qty: 1, table: null, reference: null,
        form: { name: '', mobile: '', special: '', attendees: [] },
        otpExpiry: null, cooldownEnd: null, timers: {}, zoom: 1, submitting: false,
    };

    const money = (n) => `${S.data.currency} ${Number(n).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

    async function api(url, method = 'GET', body = null) {
        const res = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : null,
            credentials: 'same-origin',
        });
        let json = {};
        try { json = await res.json(); } catch (e) { /* non-JSON */ }
        if (res.status === 419) { await Swal.fire({ icon: 'info', title: 'Session expired', text: 'The page will reload.' }); location.reload(); }
        return { ok: res.ok, status: res.status, json };
    }

    const firstError = (j) => j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Something went wrong. Please try again.');

    /* ---------- Navigation ---------- */
    function show(step) {
        S.step = step;
        $('#loading').classList.add('d-none');
        $$('[data-panel]').forEach((p) => {
            const variant = p.dataset.variant;
            const on = String(p.dataset.panel) === String(step) && (!variant || variant === S.type);
            p.classList.toggle('d-none', !on);
        });
        const n = Number(step) || 7;
        $$('#stepper li').forEach((li) => {
            const s = Number(li.dataset.step);
            li.classList.toggle('active', s === n);
            li.classList.toggle('done', s < n);
        });
        $('#stepper').classList.toggle('d-none', step === 'done');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        if (step === 4 && S.type === 'table') renderPlan();
    }

    const backTarget = () => ({ 3: 3, 4: 3, 5: 4, 6: 5 }[S.step] ?? 3);
    $$('[data-back]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); show(backTarget()); }));

    /* ---------- State / polling ---------- */
    async function loadState() {
        const { ok, json } = await api('/api/state');
        if (!ok) return null;
        S.data = json;
        return json;
    }

    function applyClosedBanner() {
        const b = $('#closedBanner');
        b.classList.toggle('d-none', !S.data.closed_reason);
        b.textContent = S.data.closed_reason || '';
    }

    async function poll() {
        if (document.hidden || !S.data) return;
        const prev = S.table;
        const json = await loadState();
        if (!json) return;
        applyClosedBanner();
        if (S.step === 4) {
            if (S.type === 'table') {
                if (prev) {
                    const t = S.data.tables.find((x) => x.id === prev.id);
                    if (!t || t.status !== 'available') {
                        S.table = null;
                        Swal.fire({ icon: 'warning', title: 'Table no longer available', text: `Table ${prev.name} was just reserved. Please choose another.` });
                    }
                }
                renderPlan();
            } else {
                renderCategories();
            }
        }
    }
    setInterval(poll, 6000);
    document.addEventListener('visibilitychange', poll);

    /* ---------- Step 1 & 2: OTP ---------- */
    function setInvalid(input, errEl, msg) {
        input.classList.toggle('is-invalid', !!msg);
        errEl.textContent = msg || '';
    }

    async function sendOtp(email, fromResend = false) {
        const btn = fromResend ? $('#resendBtn') : $('#sendOtpBtn');
        btn.disabled = true;
        const { ok, status, json } = await api('/api/otp/send', 'POST', { email });
        if (ok) {
            S.email = email;
            $('#otpEmailLabel').textContent = email;
            startOtpTimers(json.expires_in, json.cooldown);
            if (S.step !== 2) show(2);
            if (fromResend) Swal.fire({ toast: true, position: 'top', icon: 'success', title: 'New code sent', showConfirmButton: false, timer: 2500 });
            $('#otpInput').value = '';
            $('#otpInput').focus();
        } else {
            btn.disabled = false;
            if (status === 429 && json.retry_after) {
                if (S.step !== 2) { S.email = email; $('#otpEmailLabel').textContent = email; show(2); }
                startOtpTimers(null, json.retry_after);
            }
            const msg = firstError(json);
            if (fromResend || S.step === 2) Swal.fire({ icon: 'warning', title: 'Unable to send code', text: msg });
            else setInvalid($('#emailInput'), $('#emailError'), msg);
        }
        if (!fromResend) $('#sendOtpBtn').disabled = false;
    }

    function startOtpTimers(expirySec, cooldownSec) {
        clearInterval(S.timers.otp);
        if (expirySec) S.otpExpiry = Date.now() + expirySec * 1000;
        if (cooldownSec) S.cooldownEnd = Date.now() + cooldownSec * 1000;
        const tick = () => {
            const left = Math.max(0, Math.round((S.otpExpiry - Date.now()) / 1000));
            const cd = Math.max(0, Math.ceil((S.cooldownEnd - Date.now()) / 1000));
            $('#otpCountdown').textContent = left > 0 ? `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}` : 'expired';
            $('#otpCountdown').classList.toggle('text-danger', left === 0);
            const r = $('#resendBtn');
            r.disabled = cd > 0;
            r.textContent = cd > 0 ? `Resend code in ${cd}s` : 'Resend code';
            if (left === 0 && cd === 0) clearInterval(S.timers.otp);
        };
        tick();
        S.timers.otp = setInterval(tick, 1000);
    }

    $('#emailForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const input = $('#emailInput');
        const email = input.value.trim().toLowerCase();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return setInvalid(input, $('#emailError'), 'Please enter a valid email address.');
        setInvalid(input, $('#emailError'), '');
        sendOtp(email);
    });

    $('#resendBtn').addEventListener('click', () => sendOtp(S.email, true));
    $('#changeEmailBtn').addEventListener('click', () => { clearInterval(S.timers.otp); show(1); });
    $('#otpInput').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6); });

    $('#otpForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const code = $('#otpInput').value;
        if (code.length !== 6) return setInvalid($('#otpInput'), $('#otpError'), 'Enter the 6-digit code.');
        const btn = $('#verifyOtpBtn');
        btn.disabled = true;
        const { ok, json } = await api('/api/otp/verify', 'POST', { email: S.email, code });
        btn.disabled = false;
        if (!ok) {
            setInvalid($('#otpInput'), $('#otpError'), firstError(json));
            if (json.expired) { S.otpExpiry = 0; startOtpTimers(null, 0); }
            return;
        }
        setInvalid($('#otpInput'), $('#otpError'), '');
        if (json.csrf) csrf = json.csrf;
        clearInterval(S.timers.otp);
        S.email = json.email;
        await loadState();
        enterBooking();
    });

    $('#signOutBtn').addEventListener('click', async () => {
        await api('/api/otp/logout', 'POST');
        S.email = null; S.table = null; S.category = null;
        show(1);
    });

    /* ---------- Step 3 ---------- */
    function enterBooking() {
        $('#verifiedEmail').textContent = S.email;
        $('#fEmail').value = S.email;
        const hasTables = S.data.tables.length > 0;
        $('#tableTypeCard').classList.toggle('disabled', !hasTables);
        $('#tableTypeCard').disabled = !hasTables;
        applyClosedBanner();
        show(3);
        const t = window.BOOKING.initialType;
        if (t && (t === 'individual' || (t === 'table' && hasTables))) chooseType(t);
        window.BOOKING.initialType = null;
    }

    function chooseType(type) {
        if (S.data.closed_reason) return Swal.fire({ icon: 'info', title: 'Booking unavailable', text: S.data.closed_reason });
        S.type = type;
        S.category = type === 'individual' ? S.category : null;
        S.table = type === 'table' ? S.table : null;
        show(4);
        if (type === 'individual') renderCategories();
    }
    $$('.type-card').forEach((c) => c.addEventListener('click', () => chooseType(c.dataset.type)));

    /* ---------- Step 4a: tickets ---------- */
    function renderCategories() {
        const list = $('#categoryList');
        const max = S.data.max_tickets;
        const focus = document.activeElement?.id;
        list.innerHTML = S.data.categories.map((c) => {
            const sel = S.category === c.id;
            const limit = Math.max(0, Math.min(c.available, max || c.available));
            return `<div class="cat-card ${sel ? 'selected' : ''} ${c.available < 1 ? 'soldout' : ''}" data-id="${c.id}" role="button" tabindex="0">
                <div class="cat-info"><strong>${esc(c.name)}</strong><span>${esc(c.description || '')}</span>
                    <small>${c.available > 0 ? c.available + ' left' : 'Sold out'}</small></div>
                <div class="cat-price">${money(c.price)}</div>
                ${sel ? `<div class="qty" data-limit="${limit}">
                    <button type="button" data-q="-1" aria-label="Decrease">−</button><output id="qtyOut">${S.qty}</output><button type="button" data-q="1" aria-label="Increase">+</button></div>` : ''}
            </div>`;
        }).join('') || '<p class="text-muted-soft">No ticket categories are currently available.</p>';
        updateTicketTotal();
        if (focus) document.getElementById(focus)?.focus();
    }

    $('#categoryList').addEventListener('click', (e) => {
        const qbtn = e.target.closest('[data-q]');
        const card = e.target.closest('.cat-card');
        if (!card || card.classList.contains('soldout')) return;
        if (qbtn) {
            const limit = Number(card.querySelector('.qty').dataset.limit);
            S.qty = Math.min(Math.max(1, S.qty + Number(qbtn.dataset.q)), limit);
            if (S.qty === limit && Number(qbtn.dataset.q) > 0) Swal.fire({ toast: true, position: 'top', icon: 'info', title: `Maximum ${limit} for this category`, showConfirmButton: false, timer: 1800 });
        } else {
            S.category = Number(card.dataset.id);
            S.qty = 1;
        }
        renderCategories();
    });

    function updateTicketTotal() {
        const c = S.data.categories.find((x) => x.id === S.category);
        $('#ticketTotal').textContent = c ? `${S.qty} × ${money(c.price)} = ${money(c.price * S.qty)}` : '—';
        $('#ticketNext').disabled = !c || c.available < 1;
    }
    $('#ticketNext').addEventListener('click', () => goDetails());

    /* ---------- Step 4b: seating plan ---------- */
    function renderPlan() {
        const plan = $('#plan');
        if (!S.data.plan_image) { plan.innerHTML = '<p class="p-4 text-center text-muted-soft">The seating plan is not available yet.</p>'; return; }
        if (!plan.dataset.ready) {
            plan.innerHTML = `<img src="${esc(S.data.plan_image)}" alt="Seating plan" draggable="false"><div class="markers"></div>`;
            plan.dataset.ready = '1';
        }
        const labels = { available: 'available', partial: 'partially booked', pending: 'pending approval', booked: 'booked', disabled: 'unavailable' };
        $('.markers', plan).innerHTML = S.data.tables.map((t) => {
            const sel = S.table && S.table.id === t.id;
            const pct = t.status === 'partial' ? Math.round((t.seats_taken / t.capacity) * 100) : 0;
            const seatsNote = t.status === 'partial' ? ` (${t.seats_taken}/${t.capacity} seats taken)` : '';
            return `<button type="button" class="tbl s-${t.status} ${t.shape} ${sel ? 'is-selected' : ''}" data-id="${t.id}"
                style="left:${t.x}%;top:${t.y}%;width:${t.w}%;height:${t.h}%;--p:${pct}" ${t.status !== 'available' ? 'aria-disabled="true"' : ''}
                aria-label="Table ${esc(t.name)}, ${t.capacity} seats, ${labels[t.status]}${seatsNote}" title="Table ${esc(t.name)} · ${labels[t.status]}${seatsNote}">
                <span>${esc(t.name)}</span></button>`;
        }).join('');
        renderSelection();
    }

    function renderSelection() {
        const card = $('#selectionCard');
        card.hidden = !S.table;
        $('#planHint').classList.toggle('d-none', !!S.table);
        if (!S.table) return;
        $('#selName').textContent = `Table ${S.table.name}`;
        $('#selCapacity').textContent = S.table.capacity;
        $('#selPrice').textContent = money(S.table.price);
    }

    $('#plan').addEventListener('click', (e) => {
        const b = e.target.closest('.tbl');
        if (!b) return;
        const t = S.data.tables.find((x) => x.id === Number(b.dataset.id));
        if (!t) return;
        if (t.status !== 'available') {
            const why = { pending: 'This table has a booking awaiting approval.', partial: 'Some seats at this table are already taken, so it can no longer be booked as a whole table.', booked: 'This table is already booked.', disabled: 'This table is not open for booking.' }[t.status];
            return Swal.fire({ toast: true, position: 'top', icon: 'info', title: why, showConfirmButton: false, timer: 2200 });
        }
        S.table = t;
        renderPlan();
        $('#selectionCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    const setZoom = (z) => { S.zoom = Math.min(3, Math.max(1, z)); $('#plan').style.width = `${S.zoom * 100}%`; };
    $('#zoomIn').addEventListener('click', () => setZoom(S.zoom + 0.5));
    $('#zoomOut').addEventListener('click', () => setZoom(S.zoom - 0.5));

    $('#confirmTable').addEventListener('click', async () => {
        const r = await Swal.fire({
            title: `Reserve Table ${S.table.name}?`,
            html: `${S.table.capacity} seats · <strong>${esc(money(S.table.price))}</strong>`,
            icon: 'question', showCancelButton: true, confirmButtonText: 'Yes, select this table', confirmButtonColor: '#c9a24a',
        });
        if (r.isConfirmed) goDetails();
    });

    /* ---------- Step 5: details ---------- */
    function goDetails() {
        $('#fEmail').value = S.email;
        $('#fName').value = S.form.name;
        $('#fMobile').value = S.form.mobile;
        $('#fSpecial').value = S.form.special;
        const box = $('#attendeesBox');
        const show_ = S.type === 'table' && S.data.collect_attendees && S.table;
        box.classList.toggle('d-none', !show_);
        if (show_) {
            $('#attendeeList').innerHTML = Array.from({ length: S.table.capacity }, (_, i) =>
                `<div class="col-md-6"><input class="form-control form-control-sm att-name" placeholder="Guest ${i + 1} name" maxlength="120" value="${esc(S.form.attendees[i] || '')}"></div>`).join('');
        }
        show(5);
    }

    $('#detailsForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const name = $('#fName'), mobile = $('#fMobile');
        const okName = name.value.trim().length >= 2;
        const okMobile = /^\+?[0-9][0-9\s-]{7,18}$/.test(mobile.value.trim());
        name.classList.toggle('is-invalid', !okName);
        mobile.classList.toggle('is-invalid', !okMobile);
        if (!okName || !okMobile) return;
        S.form = { name: name.value.trim(), mobile: mobile.value.trim(), special: $('#fSpecial').value.trim(), attendees: $$('.att-name').map((i) => i.value.trim()) };
        goReview();
    });

    /* ---------- Step 6: review ---------- */
    async function goReview() {
        const { ok, json } = await api('/api/reference');
        if (!ok) {
            if (json.code === 'unverified') { S.email = null; show(1); }
            return Swal.fire({ icon: 'error', title: 'Please verify again', text: json.message });
        }
        S.reference = json.reference;
        const rows = [['Booking reference', `<strong>${esc(S.reference)}</strong>`], ['Name', esc(S.form.name)], ['Email', esc(S.email)], ['Mobile', esc(S.form.mobile)]];
        if (S.type === 'table') {
            rows.push(['Booking type', 'Table booking'], ['Table', esc(S.table.name)], ['Tickets', S.table.capacity], ['Table price', money(S.table.price)], ['Total', `<strong class="text-gold">${money(S.table.price)}</strong>`]);
        } else {
            const c = S.data.categories.find((x) => x.id === S.category);
            rows.push(['Booking type', 'Individual tickets'], ['Category', esc(c.name)], ['Tickets', S.qty], ['Unit price', money(c.price)], ['Total', `<strong class="text-gold">${money(c.price * S.qty)}</strong>`]);
        }
        if (S.form.special) rows.push(['Special requirements', esc(S.form.special)]);
        $('#summary').innerHTML = rows.map(([k, v]) => `<div class="row-line"><span>${k}</span><span>${v}</span></div>`).join('')
            + '<p class="small text-muted-soft mt-3 mb-0">Final prices are confirmed by the server when you submit.</p>';
        $('#agree').checked = false;
        $('#submitBooking').disabled = true;
        show(6);
    }

    $('#agree').addEventListener('change', (e) => { $('#submitBooking').disabled = !e.target.checked; });
    $('#termsLink')?.addEventListener('click', (e) => { e.preventDefault(); Swal.fire({ title: 'Terms & Conditions', html: `<div class="text-start small" style="white-space:pre-line">${esc(window.BOOKING.terms)}</div>`, confirmButtonColor: '#c9a24a' }); });

    $('#submitBooking').addEventListener('click', async () => {
        if (S.submitting) return;
        S.submitting = true;
        const btn = $('#submitBooking');
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting…';

        const payload = {
            type: S.type, name: S.form.name, mobile: S.form.mobile, special_requirements: S.form.special || null,
        };
        if (S.type === 'table') {
            payload.table_id = S.table.id;
            payload.attendees = S.form.attendees.map((n) => ({ name: n })).filter((a) => a.name);
        } else {
            payload.ticket_category_id = S.category; payload.quantity = S.qty;
        }

        const { ok, status, json } = await api('/api/bookings', 'POST', payload);
        S.submitting = false;
        btn.innerHTML = 'Submit booking request';

        if (ok) {
            $('#doneRef').textContent = json.reference;
            $('#doneMessage').textContent = json.message;
            show('done');
            return;
        }

        btn.disabled = false;
        await Swal.fire({ icon: 'error', title: status === 409 ? 'Just missed it' : 'Could not submit', text: firstError(json), confirmButtonColor: '#c9a24a' });
        if (json.code === 'unverified') { S.email = null; return show(1); }
        if (status === 409 || status === 422 || status === 403) {
            if (S.type === 'table') S.table = null;
            await loadState();
            show(4);
            if (S.type === 'individual') renderCategories();
        }
    });

    /* ---------- Init ---------- */
    (async function init() {
        const json = await loadState();
        if (!json) return Swal.fire({ icon: 'error', title: 'Unable to load', text: 'Please refresh the page.' });
        applyClosedBanner();
        if (json.verified_email) { S.email = json.verified_email; enterBooking(); } else show(1);
    })();
})();
