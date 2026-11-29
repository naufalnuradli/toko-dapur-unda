document.addEventListener('DOMContentLoaded', () => {
    // 1. Toggle Tab tanpa reload halaman (Pesanan Berjalan vs Riwayat Selesai)
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    const tabPanels = {
        active: document.getElementById('tab-panel-active'),
        history: document.getElementById('tab-panel-history'),
    };

    const switchTab = (target) => {
        tabButtons.forEach((button) => {
            const isActive = button.getAttribute('data-tab-target') === target;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        Object.entries(tabPanels).forEach(([key, panel]) => {
            if (panel) {
                panel.hidden = key !== target;
            }
        });
    };

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.getAttribute('data-tab-target');
            if (target) {
                switchTab(target);
            }
        });
    });

    // 2. Buka / tutup detail kartu di tab Riwayat Selesai
    document.querySelectorAll('[data-history-toggle]').forEach((toggleBtn) => {
        toggleBtn.addEventListener('click', () => {
            const panelId = toggleBtn.getAttribute('data-history-toggle');
            const panel = panelId ? document.getElementById(panelId) : null;
            const card = toggleBtn.closest('.history-card');

            if (!panel || !card) {
                return;
            }

            const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
            toggleBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            card.setAttribute('data-expanded', isExpanded ? 'false' : 'true');
            panel.hidden = isExpanded;
        });
    });

    // 3. Tombol "Salin No. Pesanan" (Copy to Clipboard + Feedback Tersalin)
    const copyTextFallback = (text) => {
        const input = document.createElement('input');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    };

    document.querySelectorAll('[data-copy-order]').forEach((copyBtn) => {
        copyBtn.addEventListener('click', async () => {
            const orderNumber = copyBtn.getAttribute('data-copy-order');
            const label = copyBtn.querySelector('[data-copy-label]');
            if (!orderNumber) {
                return;
            }

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(orderNumber);
                } else {
                    copyTextFallback(orderNumber);
                }
            } catch {
                copyTextFallback(orderNumber);
            }

            if (label) {
                const original = label.dataset.originalLabel || label.textContent;
                label.dataset.originalLabel = original;
                label.textContent = 'Tersalin!';
                window.clearTimeout(Number(copyBtn.dataset.copyTimer || 0));
                const timerId = window.setTimeout(() => {
                    label.textContent = original;
                }, 1800);
                copyBtn.dataset.copyTimer = String(timerId);
            }
        });
    });

    // 4. Dialog Ulasan (Eksisting)
    document.querySelectorAll('[data-review-dialog]').forEach((button) => {
        button.addEventListener('click', () => {
            const dialog = document.getElementById(button.dataset.reviewDialog);
            if (dialog instanceof HTMLDialogElement) {
                dialog.showModal();
            }
        });
    });
});

// 5. Handle newly created order: clear cart & scroll into view (Eksisting)
(function handleNewOrderHighlight() {
    const highlightedOrder = document.querySelector('[data-highlight-order]');
    if (!highlightedOrder) {
        return;
    }

    const checkoutStorageKey = 'tokoDapurUndaCart';
    const checkoutSuccessOrderStorageKey = 'tokoDapurUndaSuccessfulOrder';

    try {
        const successOrderId = window.localStorage.getItem(checkoutSuccessOrderStorageKey);
        if (successOrderId) {
            window.localStorage.removeItem(checkoutStorageKey);
            window.localStorage.removeItem(checkoutSuccessOrderStorageKey);
            window.dispatchEvent(new Event('customer-cart:updated'));
        }
    } catch { /* storage unavailable */ }

    window.requestAnimationFrame(() => {
        highlightedOrder.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    try {
        const url = new URL(window.location.href);
        if (url.searchParams.has('new_order')) {
            url.searchParams.delete('new_order');
            window.history.replaceState(null, '', url.pathname + url.search);
        }
    } catch { /* URL manipulation failed */ }
})();
