document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Confirm forms with data-confirm attribute using Bootstrap modal (fallback to native confirm)
    const confirmModalEl = document.getElementById('hotelConfirmModal');
    const confirmMsgEl = document.getElementById('hotelConfirmMessage');
    const confirmSubmitBtn = document.getElementById('hotelConfirmSubmit');
    let pendingForm = null;

    if (confirmModalEl && window.bootstrap && confirmSubmitBtn) {
        const confirmModal = new bootstrap.Modal(confirmModalEl);

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                pendingForm = form;
                confirmMsgEl.textContent = form.getAttribute('data-confirm') || 'Are you sure you want to continue?';
                confirmModal.show();
            });
        });

        confirmSubmitBtn.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                confirmModal.hide();
                pendingForm.submit();
            }
        });
    } else {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                const msg = form.getAttribute('data-confirm') || 'Are you sure?';
                if (!window.confirm(msg)) {
                    e.preventDefault();
                }
            });
        });
    }
});
