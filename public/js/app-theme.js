document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('sidebarBackdrop');
    const sidebarEl = document.getElementById('ghSidebar');
    const flyoutTriggers = document.querySelectorAll('[data-flyout-trigger]');
    const flyoutCards = document.querySelectorAll('.gh-flyout-card');

    let activeGroup = null;
    let activeTrigger = null;

    function closeAllFlyouts() {
        flyoutCards.forEach(function (card) {
            card.classList.remove('is-open');
        });
        flyoutTriggers.forEach(function (btn) {
            btn.classList.remove('is-flyout-open');
            btn.setAttribute('aria-expanded', 'false');
        });
        activeGroup = null;
        activeTrigger = null;
    }

    function positionFlyout(card, trigger) {
        if (!card || !trigger) {
            return;
        }
        if (window.innerWidth < 992) {
            card.style.top = '82px';
            card.style.left = '14px';
            card.style.right = '14px';
            return;
        }

        const sidebarRect = sidebarEl ? sidebarEl.getBoundingClientRect() : { right: 274 };
        const triggerRect = trigger.getBoundingClientRect();

        // Briefly reveal to measure height accurately
        const wasHidden = !card.classList.contains('is-open');
        if (wasHidden) {
            card.style.visibility = 'hidden';
            card.style.display = 'block';
        }
        const panelHeight = card.offsetHeight || 280;
        if (wasHidden) {
            card.style.display = '';
            card.style.visibility = '';
        }

        let topPos = Math.max(76, triggerRect.top - 12);
        const maxTop = Math.max(76, window.innerHeight - panelHeight - 16);
        if (topPos > maxTop) {
            topPos = maxTop;
        }

        card.style.top = Math.round(topPos) + 'px';
        card.style.left = Math.round(sidebarRect.right + 12) + 'px';
        card.style.right = 'auto';
    }

    function openFlyout(groupKey, trigger) {
        const card = document.querySelector('[data-flyout="' + groupKey + '"]');
        if (!card) {
            return;
        }

        if (activeGroup === groupKey) {
            closeAllFlyouts();
            return;
        }

        closeAllFlyouts();
        positionFlyout(card, trigger);
        card.classList.add('is-open');
        trigger.classList.add('is-flyout-open');
        trigger.setAttribute('aria-expanded', 'true');
        activeGroup = groupKey;
        activeTrigger = trigger;
    }

    flyoutTriggers.forEach(function (trigger) {
        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const groupKey = trigger.getAttribute('data-flyout-trigger');
            openFlyout(groupKey, trigger);
        });
    });

    document.querySelectorAll('[data-flyout-close]').forEach(function (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAllFlyouts();
        });
    });

    document.addEventListener('click', function (e) {
        if (!activeGroup) {
            return;
        }
        if (sidebarEl && sidebarEl.contains(e.target)) {
            return;
        }
        const activeCard = document.querySelector('[data-flyout="' + activeGroup + '"]');
        if (activeCard && activeCard.contains(e.target)) {
            return;
        }
        closeAllFlyouts();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && activeGroup) {
            closeAllFlyouts();
        }
    });

    window.addEventListener('resize', function () {
        if (activeGroup && activeTrigger) {
            const activeCard = document.querySelector('[data-flyout="' + activeGroup + '"]');
            positionFlyout(activeCard, activeTrigger);
        }
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
                if (activeGroup && activeTrigger) {
                    const activeCard = document.querySelector('[data-flyout="' + activeGroup + '"]');
                    setTimeout(function () {
                        positionFlyout(activeCard, activeTrigger);
                    }, 250);
                }
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
            closeAllFlyouts();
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
