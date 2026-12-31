(() => {
    'use strict';
    const $ = (s, r = document) => r.querySelector(s);
    const shell = $('#shell');
    const mobile = () => matchMedia('(max-width: 991px)').matches;

    if (localStorage.getItem('sidebar') === 'collapsed' && !mobile()) shell.classList.add('sidebar-collapsed');
    $('#sidebarToggle')?.addEventListener('click', () => {
        if (mobile()) return shell.classList.toggle('sidebar-open');
        shell.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar', shell.classList.contains('sidebar-collapsed') ? 'collapsed' : 'open');
    });
    $('#backdrop')?.addEventListener('click', () => shell.classList.remove('sidebar-open'));

    const toast = (icon, title) => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3500, timerProgressBar: true });
    window.adminToast = toast;

    const f = window.FLASH || {};
    if (f.success) toast('success', f.success);
    if (f.error) Swal.fire({ icon: 'error', title: 'Error', text: f.error });
    if (f.errors && f.errors.length) Swal.fire({ icon: 'error', title: 'Please fix the following', html: '<ul class="text-start mb-0">' + f.errors.map((e) => `<li>${String(e).replace(/[<>&]/g, '')}</li>`).join('') + '</ul>' });

    // <form data-confirm="Are you sure?"> and <form data-prompt="Reason?"> (adds a "reason" field)
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (form.dataset.confirmed) return;
        const confirmMsg = form.dataset.confirm;
        const promptMsg = form.dataset.prompt;
        if (!confirmMsg && !promptMsg) return;
        e.preventDefault();

        const opts = {
            icon: 'question', title: confirmMsg || promptMsg, showCancelButton: true,
            confirmButtonColor: form.dataset.danger ? '#dc2626' : '#0b1530', confirmButtonText: form.dataset.button || 'Confirm',
        };
        if (promptMsg) Object.assign(opts, { input: 'textarea', inputAttributes: { maxlength: 500 }, inputValidator: (v) => (!v.trim() ? 'A reason is required.' : undefined) });
        const res = await Swal.fire(opts);
        if (!res.isConfirmed) return;

        if (promptMsg) {
            let h = form.querySelector('input[name=reason]');
            if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'reason'; form.appendChild(h); }
            h.value = res.value;
        }
        form.dataset.confirmed = '1';
        form.submit();
    });

    // Disable submit buttons after first click to prevent duplicate posts
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        e.target.querySelectorAll('button[type=submit]:not([data-keep]), button:not([type])').forEach((b) => setTimeout(() => { b.disabled = true; }, 0));
    });
})();
