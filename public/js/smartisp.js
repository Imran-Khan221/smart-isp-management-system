document.addEventListener('DOMContentLoaded', function () {
    // Sidebar Toggle
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-mobile-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-mobile-open');
        });
    }

    document.querySelectorAll('.isp-sidebar-close').forEach(btn => {
        btn.addEventListener('click', function () {
            document.body.classList.remove('sidebar-mobile-open');
        });
    });

    // Sidebar Menu Live Search
    const menuSearch = document.getElementById('sidebarMenuSearch');
    if (menuSearch) {
        menuSearch.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            const links = document.querySelectorAll('.isp-sidebar-nav .isp-nav-link');
            links.forEach(link => {
                const text = link.textContent.trim().toLowerCase();
                link.style.display = text.includes(term) || term === '' ? 'flex' : 'none';
            });
        });
    }

    // Reusable Confirm Modal Handler
    const confirmModalEl = document.getElementById('ispConfirmModal');
    if (confirmModalEl && typeof bootstrap !== 'undefined') {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const confirmMessage = document.getElementById('ispConfirmMessage');
        const confirmBtn = document.getElementById('ispConfirmSubmitBtn');
        let pendingForm = null;

        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === 'true') return;
                e.preventDefault();
                pendingForm = form;
                confirmMessage.textContent = form.dataset.confirm || 'Are you sure you want to proceed?';
                confirmModal.show();
            });
        });

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                if (pendingForm) {
                    pendingForm.dataset.confirmed = 'true';
                    confirmModal.hide();
                    pendingForm.submit();
                }
            });
        }
    }

    // Auto-dismiss alerts after 6 seconds
    document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
        setTimeout(() => {
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

    // Show Bootstrap Toasts
    document.querySelectorAll('.isp-live-toast').forEach(el => {
        if (typeof bootstrap !== 'undefined') {
            bootstrap.Toast.getOrCreateInstance(el, { delay: 4500 }).show();
        }
    });

    // Loading state on non-GET form submit
    document.querySelectorAll('form').forEach(form => {
        if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
        form.addEventListener('submit', function () {
            if (form.dataset.confirm && form.dataset.confirmed !== 'true') return;
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.dataset.submitted) {
                btn.dataset.submitted = 'true';
                btn.disabled = true;
                btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>');
            }
        });
    });

    // Reset button states when restored from browser back-forward cache
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[data-submitted="true"]').forEach(btn => {
            btn.disabled = false;
            delete btn.dataset.submitted;
            btn.querySelector('.spinner-border')?.remove();
        });
    });
});
