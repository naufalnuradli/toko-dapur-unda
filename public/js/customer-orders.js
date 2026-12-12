document.addEventListener('DOMContentLoaded', () => {
    // 1. Segmented Toggle Pill + Smooth Panel Transition (Pesanan Berjalan vs Riwayat Selesai)
    const tabList = document.querySelector('[data-orders-tabs]');
    const tabPill = document.querySelector('[data-orders-tab-pill]');
    const tabButtons = Array.from(document.querySelectorAll('[data-tab-target]'));
    const tabPanels = {
        active: document.getElementById('tab-panel-active'),
        history: document.getElementById('tab-panel-history'),
    };

    const getActiveButton = () =>
        tabButtons.find((button) => button.classList.contains('is-active')) || tabButtons[0] || null;

    const positionPill = (activeButton) => {
        if (!tabList || !tabPill || !activeButton) {
            return;
        }

        const containerRect = tabList.getBoundingClientRect();
        const buttonRect = activeButton.getBoundingClientRect();
        const offsetX = buttonRect.left - containerRect.left - tabList.clientLeft;

        tabPill.style.width = `${buttonRect.width}px`;
        tabPill.style.transform = `translate3d(${offsetX}px, 0, 0)`;
    };

    const syncUrlTab = (target) => {
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', target);
            window.history.replaceState(null, '', url.pathname + url.search + url.hash);
        } catch {
            // URL manipulation failed
        }
    };

    const switchTab = (target, { animate = true, updateUrl = true } = {}) => {
        const normalizedTarget = target === 'history' ? 'history' : 'active';
        let activeButton = null;

        tabButtons.forEach((button) => {
            const isActive = button.getAttribute('data-tab-target') === normalizedTarget;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            button.setAttribute('tabindex', isActive ? '0' : '-1');
            if (isActive) {
                activeButton = button;
            }
        });

        Object.entries(tabPanels).forEach(([key, panel]) => {
            if (!panel) {
                return;
            }

            const shouldShow = key === normalizedTarget;
            panel.hidden = !shouldShow;
            panel.classList.remove('is-entering');

            if (shouldShow && animate) {
                void panel.offsetWidth;
                panel.classList.add('is-entering');
            }
        });

        positionPill(activeButton);

        if (updateUrl) {
            syncUrlTab(normalizedTarget);
        }
    };

    if (tabList && tabButtons.length > 0) {
        const queryTab = new URLSearchParams(window.location.search).get('tab');
        const initialTab = queryTab === 'history'
            ? 'history'
            : (tabList.getAttribute('data-initial-tab') || 'active');

        switchTab(initialTab, { animate: false, updateUrl: false });

        window.requestAnimationFrame(() => {
            positionPill(getActiveButton());
            window.requestAnimationFrame(() => {
                tabList.classList.add('is-pill-ready');
            });
        });

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => {
                positionPill(getActiveButton());
            });
        }

        let resizeRafId = 0;
        const schedulePillReposition = () => {
            if (resizeRafId) {
                window.cancelAnimationFrame(resizeRafId);
            }
            resizeRafId = window.requestAnimationFrame(() => {
                positionPill(getActiveButton());
                resizeRafId = 0;
            });
        };

        window.addEventListener('resize', schedulePillReposition);

        if (typeof window.ResizeObserver === 'function') {
            const resizeObserver = new window.ResizeObserver(schedulePillReposition);
            resizeObserver.observe(tabList);
        }

        tabButtons.forEach((button, index) => {
            button.addEventListener('click', () => {
                const target = button.getAttribute('data-tab-target');
                if (target) {
                    switchTab(target, { animate: true, updateUrl: true });
                }
            });

            button.addEventListener('keydown', (event) => {
                let nextIndex = null;
                if (event.key === 'ArrowRight') {
                    nextIndex = (index + 1) % tabButtons.length;
                } else if (event.key === 'ArrowLeft') {
                    nextIndex = (index - 1 + tabButtons.length) % tabButtons.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabButtons.length - 1;
                }

                if (nextIndex !== null) {
                    event.preventDefault();
                    const nextButton = tabButtons[nextIndex];
                    const nextTarget = nextButton.getAttribute('data-tab-target');
                    if (nextTarget) {
                        switchTab(nextTarget, { animate: true, updateUrl: true });
                        nextButton.focus();
                    }
                }
            });
        });
    }

    // 2. Buka / tutup detail kartu di tab Riwayat Selesai (transisi CSS grid-template-rows)
    document.querySelectorAll('[data-history-toggle]').forEach((toggleBtn) => {
        toggleBtn.addEventListener('click', () => {
            const item = toggleBtn.closest('[data-history-item], .du-orders-history-item');
            const body = item ? item.querySelector('[data-history-body]') : null;

            if (!item || !body) {
                return;
            }

            const willOpen = !item.classList.contains('is-open');
            item.classList.toggle('is-open', willOpen);
            toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            body.setAttribute('aria-hidden', willOpen ? 'false' : 'true');
            body.inert = !willOpen;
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

    // 4. Form Ulasan Interaktif (.du-orders-review-*)
    const ratingDescriptions = {
        1: 'Kurang Memuaskan',
        2: 'Perlu Perbaikan',
        3: 'Cukup Enak',
        4: 'Enak & Memuaskan',
        5: 'Sangat Enak, Rekomendasi!',
    };

    document.querySelectorAll('[data-review-card]').forEach((card) => {
        const drawer = card.querySelector('[data-review-drawer]');
        const toggleButtons = Array.from(card.querySelectorAll('[data-review-toggle]'));
        const cancelButton = card.querySelector('[data-review-cancel]');
        const starsContainer = card.querySelector('[data-review-stars]');
        const starLabels = Array.from(card.querySelectorAll('.du-orders-review-star-label'));
        const ratingLabelEl = card.querySelector('[data-review-rating-label]');
        const textarea = card.querySelector('[data-review-textarea]');
        const counterEl = card.querySelector('[data-review-counter]');
        const chipButtons = Array.from(card.querySelectorAll('[data-review-chip]'));

        const setDrawerOpen = (willOpen) => {
            if (!drawer) {
                return;
            }
            card.classList.toggle('is-form-open', willOpen);
            drawer.setAttribute('aria-hidden', willOpen ? 'false' : 'true');
            drawer.inert = !willOpen;
            toggleButtons.forEach((btn) => {
                btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
            if (willOpen && textarea) {
                window.setTimeout(() => {
                    textarea.focus({ preventScroll: true });
                }, 160);
            }
        };

        toggleButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                setDrawerOpen(!card.classList.contains('is-form-open'));
            });
        });

        if (cancelButton) {
            cancelButton.addEventListener('click', () => {
                setDrawerOpen(false);
            });
        }

        const getCheckedRating = () => {
            const checkedInput = card.querySelector('input[name="rating"]:checked');
            return checkedInput ? Number(checkedInput.value) : 5;
        };

        const renderStars = (activeValue, hoveredValue = 0) => {
            const displayValue = hoveredValue > 0 ? hoveredValue : activeValue;
            starLabels.forEach((label) => {
                const value = Number(label.getAttribute('data-star-value') || 0);
                label.classList.toggle('is-active', value <= displayValue);
                label.classList.toggle('is-hovered', hoveredValue > 0 && value <= hoveredValue);
            });
            if (ratingLabelEl) {
                ratingLabelEl.textContent = ratingDescriptions[displayValue] || '';
            }
        };

        renderStars(getCheckedRating());

        starLabels.forEach((label) => {
            const value = Number(label.getAttribute('data-star-value') || 0);
            const radio = label.querySelector('input[name="rating"]');

            label.addEventListener('mouseenter', () => {
                renderStars(getCheckedRating(), value);
            });

            label.addEventListener('focusin', () => {
                renderStars(getCheckedRating(), value);
            });

            if (radio) {
                radio.addEventListener('change', () => {
                    renderStars(getCheckedRating(), 0);
                });
            }
        });

        if (starsContainer) {
            starsContainer.addEventListener('mouseleave', () => {
                renderStars(getCheckedRating(), 0);
            });
            starsContainer.addEventListener('focusout', () => {
                window.requestAnimationFrame(() => {
                    if (!starsContainer.contains(document.activeElement)) {
                        renderStars(getCheckedRating(), 0);
                    }
                });
            });
        }

        const updateCounterAndChips = () => {
            if (!textarea) {
                return;
            }
            const length = textarea.value.length;
            if (counterEl) {
                counterEl.textContent = `${length} / 500 karakter`;
            }
            const lowerVal = textarea.value.toLowerCase();
            chipButtons.forEach((chip) => {
                const phrase = chip.getAttribute('data-review-chip') || '';
                chip.classList.toggle('is-selected', phrase !== '' && lowerVal.includes(phrase.toLowerCase()));
            });
        };

        if (textarea) {
            updateCounterAndChips();
            textarea.addEventListener('input', updateCounterAndChips);
        }

        chipButtons.forEach((chip) => {
            chip.addEventListener('click', () => {
                if (!textarea) {
                    return;
                }
                const phrase = chip.getAttribute('data-review-chip') || '';
                if (!phrase) {
                    return;
                }

                const current = textarea.value.trim();
                if (current.toLowerCase().includes(phrase.toLowerCase())) {
                    textarea.focus();
                    return;
                }

                const separator = current.length === 0
                    ? ''
                    : (/[.!?]$/.test(current) ? ' ' : ', ');
                const nextValue = `${current}${separator}${phrase}`.slice(0, 500);
                textarea.value = nextValue;
                updateCounterAndChips();
                textarea.focus();
            });
        });
    });

    // 6. Smart Polling Real-Time Alur Pemrosesan Pesanan (3 detik)
    const realtimeOrderWrappers = Array.from(document.querySelectorAll('[data-realtime-order]'));
    if (realtimeOrderWrappers.length > 0) {
        const FINAL_STATUSES = new Set(['completed', 'cancelled']);
        const FINAL_PAYMENT_STATUSES = new Set(['expired', 'failed']);
        const PILL_CLASS_PREFIX = 'status-pill--';
        const TRACK_FILL_BY_STEP = {
            0: '0%',
            1: '14%',
            2: '44%',
            3: '68%',
            4: '80%',
        };

        const DONE_ICON_SVG = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>';
        const CURRENT_ICON_SVG = '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>';

        const getToastStack = () => {
            let stack = document.querySelector('[data-realtime-toast-stack]');
            if (!stack) {
                stack = document.createElement('div');
                stack.className = 'du-realtime-toast-stack';
                stack.setAttribute('data-realtime-toast-stack', '');
                stack.setAttribute('aria-live', 'polite');
                stack.setAttribute('aria-atomic', 'true');
                document.body.appendChild(stack);
            }
            return stack;
        };

        const showRealtimeToast = (message) => {
            const stack = getToastStack();
            const toast = document.createElement('div');
            toast.className = 'du-realtime-toast';
            toast.setAttribute('role', 'status');

            const dot = document.createElement('span');
            dot.className = 'du-realtime-toast-dot';
            dot.setAttribute('aria-hidden', 'true');

            const text = document.createElement('span');
            text.className = 'du-realtime-toast-text';
            text.textContent = message;

            toast.appendChild(dot);
            toast.appendChild(text);
            stack.appendChild(toast);

            window.requestAnimationFrame(() => {
                toast.classList.add('is-visible');
            });

            window.setTimeout(() => {
                toast.classList.remove('is-visible');
                window.setTimeout(() => {
                    toast.remove();
                }, 260);
            }, 4500);
        };

        const trackedOrders = realtimeOrderWrappers.map((wrapper) => {
            const status = wrapper.getAttribute('data-current-status') || '';
            const paymentStatus = wrapper.getAttribute('data-current-payment-status') || '';
            return {
                wrapper,
                orderId: wrapper.getAttribute('data-order-id') || '',
                url: wrapper.getAttribute('data-status-url') || '',
                status,
                paymentStatus,
                step: Number(wrapper.getAttribute('data-current-step') || 1),
                createdTime: wrapper.getAttribute('data-created-time') || '',
                isFinal: FINAL_STATUSES.has(status) || FINAL_PAYMENT_STATUSES.has(paymentStatus),
                inFlight: false,
            };
        }).filter((item) => item.url !== '');

        const applyOrderUpdate = (item, data) => {
            const { wrapper, createdTime } = item;
            const nextStep = Number(data.current_step ?? item.step);
            const nextStatus = data.status || item.status;
            const updatedTime = data.updated_time_wib || createdTime;

            // 1. Update stepper nodes & track fill
            const trackFill = wrapper.querySelector('[data-stepper-fill]');
            if (trackFill) {
                trackFill.style.width = TRACK_FILL_BY_STEP[nextStep] ?? '0%';
            }

            const stepperSubtitle = wrapper.querySelector('[data-stepper-subtitle]');
            if (stepperSubtitle && data.stage_summary) {
                stepperSubtitle.textContent = data.stage_summary;
            }

            wrapper.querySelectorAll('[data-step-index]').forEach((node) => {
                const stepNum = Number(node.getAttribute('data-step-index') || 0);
                const isDone = nextStep > 0 && (stepNum < nextStep || (nextStatus === 'completed' && stepNum === 4));
                const isCurrent = nextStep > 0 && stepNum === nextStep && nextStatus !== 'completed';
                const isPending = !isDone && !isCurrent;

                node.classList.toggle('is-done', isDone);
                node.classList.toggle('is-current', isCurrent);
                node.classList.toggle('is-pending', isPending);
                node.classList.toggle('du-orders-step-final', nextStatus === 'completed' && stepNum === 4);

                const circle = node.querySelector('[data-step-circle]');
                if (circle) {
                    if (isDone) {
                        circle.innerHTML = DONE_ICON_SVG;
                    } else if (isCurrent) {
                        circle.innerHTML = CURRENT_ICON_SVG;
                    } else {
                        circle.textContent = String(stepNum);
                    }
                }

                const desc = node.querySelector('[data-step-desc]');
                if (desc && stepNum === 1) {
                    desc.textContent = nextStatus === 'awaiting_payment'
                        ? 'Pesanan tercatat, menunggu penyelesaian pembayaran'
                        : 'Pesanan diterima sistem dan masuk antrean outlet';
                }

                const caption = node.querySelector('[data-step-caption]');
                if (caption) {
                    if (stepNum === 1) {
                        caption.textContent = nextStep > 1
                            ? `${createdTime} • Sukses`
                            : (nextStatus === 'awaiting_payment' ? 'MENUNGGU BAYAR' : 'SEDANG DIPROSES');
                    } else if (stepNum === 2) {
                        caption.textContent = nextStep > 2
                            ? `${updatedTime} • Rapi`
                            : (nextStep === 2 ? 'SEDANG DIKEMAS' : 'Menunggu Antrean');
                    } else if (stepNum === 3) {
                        caption.textContent = nextStep > 3
                            ? 'Selesai'
                            : (nextStep === 3 ? 'TERSEDIA SEKARANG' : 'Menunggu Pengemasan');
                    } else if (stepNum === 4) {
                        caption.textContent = nextStep === 4
                            ? (nextStatus === 'completed' ? `${updatedTime} • Selesai` : 'Selesai')
                            : 'Menunggu Pengambilan';
                    }
                }
            });

            // 2. Update main status badge & payment status
            const statusBadge = wrapper.querySelector('[data-order-status-badge]');
            if (statusBadge) {
                Array.from(statusBadge.classList).forEach((cls) => {
                    if (cls.startsWith(PILL_CLASS_PREFIX)) {
                        statusBadge.classList.remove(cls);
                    }
                });
                if (data.status_pill_class) {
                    statusBadge.classList.add(data.status_pill_class);
                }
                const badgeText = statusBadge.querySelector('[data-order-status-text]');
                if (badgeText && data.status_label) {
                    badgeText.textContent = data.status_label;
                }
            }

            const paymentStatusEl = wrapper.querySelector('[data-order-payment-status]');
            if (paymentStatusEl && data.payment_status_label) {
                paymentStatusEl.textContent = data.payment_status_label;
            }

            if (data.payment_status === 'paid') {
                const continuePayBtn = wrapper.querySelector('[data-continue-payment-btn]');
                if (continuePayBtn) {
                    continuePayBtn.hidden = true;
                }
            }

            // 3. Handle completed state: show Download Struk PDF button
            if (nextStatus === 'completed') {
                const finalReceiptBtn = wrapper.querySelector('[data-final-receipt-btn]');
                if (finalReceiptBtn) {
                    finalReceiptBtn.hidden = false;
                }
                const receiptBtnLabel = wrapper.querySelector('[data-order-receipt-btn] span');
                if (receiptBtnLabel) {
                    receiptBtnLabel.textContent = 'Unduh Struk (PDF)';
                }
            }

            wrapper.setAttribute('data-current-status', nextStatus);
            wrapper.setAttribute('data-current-payment-status', data.payment_status || item.paymentStatus);
            wrapper.setAttribute('data-current-step', String(nextStep));
        };

        let pollTimerId = 0;

        const stopPollingIfAllFinal = () => {
            if (trackedOrders.every((item) => item.isFinal)) {
                if (pollTimerId) {
                    window.clearInterval(pollTimerId);
                    pollTimerId = 0;
                }
                document.removeEventListener('visibilitychange', handleVisibilityChange);
            }
        };

        const pollAllOrders = () => {
            if (document.hidden) {
                return;
            }

            trackedOrders.forEach(async (item) => {
                if (item.isFinal || item.inFlight) {
                    return;
                }

                item.inFlight = true;
                try {
                    const response = await window.fetch(item.url, {
                        method: 'GET',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });

                    if (response.status === 401 || response.status === 403 || response.status === 404) {
                        item.isFinal = true;
                        stopPollingIfAllFinal();
                        return;
                    }

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();
                    const statusChanged = Boolean(data.status) && data.status !== item.status;
                    const paymentChanged = Boolean(data.payment_status) && data.payment_status !== item.paymentStatus;

                    if (statusChanged || paymentChanged) {
                        applyOrderUpdate(item, data);

                        if (statusChanged) {
                            showRealtimeToast(`Status pesanan #${item.orderId} diperbarui: ${data.status_label}`);
                        } else if (paymentChanged && data.payment_status_label) {
                            showRealtimeToast(`Pembayaran pesanan #${item.orderId}: ${data.payment_status_label}`);
                        }

                        item.status = data.status || item.status;
                        item.paymentStatus = data.payment_status || item.paymentStatus;
                        item.step = Number(data.current_step ?? item.step);
                    }

                    if (data.is_final) {
                        item.isFinal = true;
                        stopPollingIfAllFinal();
                    }
                } catch {
                    // Ignore transient network errors; next interval will retry
                } finally {
                    item.inFlight = false;
                }
            });
        };

        const handleVisibilityChange = () => {
            if (!document.hidden) {
                pollAllOrders();
            }
        };

        if (!trackedOrders.every((item) => item.isFinal)) {
            pollTimerId = window.setInterval(pollAllOrders, 3000);
            document.addEventListener('visibilitychange', handleVisibilityChange);
        }
    }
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
