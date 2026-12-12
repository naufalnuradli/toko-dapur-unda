(() => {
    const tabsContainer = document.querySelector('[data-orders-tabs]');
    const indicator = document.querySelector('[data-orders-tab-indicator]');
    const queueContainer = document.querySelector('[data-orders-queue-container]');
    const filterForm = document.querySelector('[data-orders-filter-form]');
    const statusInput = document.querySelector('[data-orders-status-input]');
    const searchInput = document.querySelector('[data-orders-search-input]');
    const searchClearBtn = document.querySelector('[data-orders-search-clear]');
    const paymentSelect = document.querySelector('[data-orders-payment-select]');
    const dateInput = document.querySelector('[data-orders-date-input]');

    if (!tabsContainer || !queueContainer) {
        return;
    }

    const tabs = Array.from(tabsContainer.querySelectorAll('[data-order-tab]'));
    let activeController = null;
    let searchDebounceTimer = null;

    const toggleClearButton = () => {
        if (!searchClearBtn || !searchInput) {
            return;
        }

        searchClearBtn.classList.toggle('is-visible', searchInput.value.trim() !== '');
    };

    const getActiveTab = () => tabs.find((tab) => tab.classList.contains('is-selected')) || tabs[0] || null;

    const positionIndicator = (targetTab, immediate = false) => {
        if (!indicator || !targetTab) {
            return;
        }

        if (immediate) {
            tabsContainer.classList.add('is-indicator-immediate');
        }

        indicator.style.width = `${targetTab.offsetWidth}px`;
        indicator.style.height = `${targetTab.offsetHeight}px`;
        indicator.style.transform = `translate3d(${targetTab.offsetLeft}px, ${targetTab.offsetTop}px, 0)`;
        tabsContainer.classList.add('has-indicator');

        if (immediate) {
            void indicator.offsetWidth;
            tabsContainer.classList.remove('is-indicator-immediate');
        }
    };

    const setActiveStatusUI = (nextStatus, { immediate = false } = {}) => {
        const normalized = nextStatus ?? '';

        if (statusInput) {
            statusInput.value = normalized;
        }

        let selectedTab = null;

        tabs.forEach((tab) => {
            const isMatch = (tab.dataset.status ?? '') === normalized;
            tab.classList.toggle('is-selected', isMatch);

            if (isMatch) {
                tab.setAttribute('aria-current', 'page');
                selectedTab = tab;
            } else {
                tab.removeAttribute('aria-current');
            }
        });

        if (selectedTab) {
            positionIndicator(selectedTab, immediate);
            selectedTab.scrollIntoView({ behavior: immediate ? 'auto' : 'smooth', block: 'nearest', inline: 'nearest' });
        }
    };

    const syncTabLinks = (baseUrl) => {
        const parsed = new URL(baseUrl, window.location.origin);

        tabs.forEach((tab) => {
            const tabUrl = new URL(tab.href, window.location.origin);
            const tabStatus = tab.dataset.status ?? '';

            tabUrl.search = '';
            ['search', 'payment_method', 'date'].forEach((param) => {
                const value = parsed.searchParams.get(param);
                if (value !== null && value.trim() !== '') {
                    tabUrl.searchParams.set(param, value.trim());
                }
            });

            if (tabStatus !== '') {
                tabUrl.searchParams.set('status', tabStatus);
            }

            tab.href = tabUrl.toString();
        });
    };

    const updateTabCounts = (counts) => {
        if (!counts || typeof counts !== 'object') {
            return;
        }

        let hasChanged = false;

        tabs.forEach((tab) => {
            const key = tab.dataset.status ?? '';
            const badge = tab.querySelector('[data-order-tab-count]');

            if (badge && Object.prototype.hasOwnProperty.call(counts, key)) {
                const nextValue = String(counts[key]);
                if (badge.textContent !== nextValue) {
                    badge.textContent = nextValue;
                    hasChanged = true;
                }
            }
        });

        if (hasChanged) {
            positionIndicator(getActiveTab(), false);
        }
    };

    const bindQueueForms = () => {
        const quickActionBoxes = queueContainer.querySelectorAll('.admin-order-quick-actions');
        quickActionBoxes.forEach((box) => {
            box.addEventListener('click', (event) => {
                event.stopPropagation();
            });
        });

        const forms = queueContainer.querySelectorAll('.admin-order-quick-actions form');
        forms.forEach((form) => {
            form.addEventListener('click', (event) => {
                event.stopPropagation();
            });
            form.addEventListener('submit', () => {
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                }
            });
        });
    };

    const buildUrlFromForm = (overrideStatus = null, resetPage = true) => {
        const action = filterForm ? filterForm.getAttribute('action') || window.location.pathname : window.location.pathname;
        const url = new URL(action, window.location.origin);

        if (filterForm) {
            const formData = new FormData(filterForm);
            formData.forEach((value, key) => {
                const stringValue = String(value).trim();
                if (stringValue !== '' && key !== 'status' && !(resetPage && key === 'page')) {
                    url.searchParams.set(key, stringValue);
                }
            });
        }

        const statusValue = overrideStatus !== null ? overrideStatus : (statusInput ? statusInput.value : '');
        if (statusValue !== '') {
            url.searchParams.set('status', statusValue);
        }

        return url.toString();
    };

    const syncFormFromUrl = (urlString) => {
        if (!filterForm) {
            return;
        }

        const parsed = new URL(urlString, window.location.origin);
        const searchField = filterForm.querySelector('input[name="search"]');
        const paymentSelect = filterForm.querySelector('select[name="payment_method"]');
        const dateInput = filterForm.querySelector('input[name="date"]');

        if (searchField) {
            searchField.value = parsed.searchParams.get('search') ?? '';
        }
        if (paymentSelect) {
            paymentSelect.value = parsed.searchParams.get('payment_method') ?? '';
        }
        if (dateInput) {
            dateInput.value = parsed.searchParams.get('date') ?? '';
        }

        toggleClearButton();
    };

    const loadOrders = async (url, { pushHistory = true } = {}) => {
        if (activeController) {
            activeController.abort();
        }

        activeController = new AbortController();
        queueContainer.classList.add('is-loading');
        queueContainer.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (typeof data.html !== 'string') {
                throw new Error('Invalid partial response');
            }

            if (pushHistory) {
                window.history.pushState({ url }, '', url);
            }

            setActiveStatusUI(data.selectedStatus ?? '');
            updateTabCounts(data.counts);
            syncTabLinks(url);

            queueContainer.classList.add('is-entering');
            queueContainer.innerHTML = data.html;
            queueContainer.classList.remove('is-loading');
            queueContainer.removeAttribute('aria-busy');
            void queueContainer.offsetHeight;

            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => {
                    queueContainer.classList.remove('is-entering');
                });
            });

            bindQueueForms();
            if (typeof window.duRefreshLazyObserver === 'function') {
                window.duRefreshLazyObserver(queueContainer);
            }
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return;
            }

            queueContainer.classList.remove('is-loading');
            queueContainer.removeAttribute('aria-busy');
            window.location.href = url;
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            const nextStatus = tab.dataset.status ?? '';
            const targetUrl = buildUrlFromForm(nextStatus, true);

            setActiveStatusUI(nextStatus);
            loadOrders(targetUrl, { pushHistory: true });
        });
    });

    if (filterForm) {
        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            const targetUrl = buildUrlFromForm(null, true);
            loadOrders(targetUrl, { pushHistory: true });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            toggleClearButton();
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            searchDebounceTimer = window.setTimeout(() => {
                const targetUrl = buildUrlFromForm(null, true);
                loadOrders(targetUrl, { pushHistory: true });
            }, 300);
        });
    }

    if (searchClearBtn && searchInput) {
        searchClearBtn.addEventListener('click', () => {
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            searchInput.value = '';
            toggleClearButton();
            searchInput.focus();
            const targetUrl = buildUrlFromForm(null, true);
            loadOrders(targetUrl, { pushHistory: true });
        });
    }

    if (paymentSelect) {
        paymentSelect.addEventListener('change', () => {
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            const targetUrl = buildUrlFromForm(null, true);
            loadOrders(targetUrl, { pushHistory: true });
        });
    }

    if (dateInput) {
        dateInput.addEventListener('change', () => {
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            const targetUrl = buildUrlFromForm(null, true);
            loadOrders(targetUrl, { pushHistory: true });
        });
    }

    queueContainer.addEventListener('click', (event) => {
        const paginationLink = event.target.closest('.admin-pagination a, .du-pagination-nav a');
        if (paginationLink) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            loadOrders(paginationLink.href, { pushHistory: true });
            return;
        }

        if (event.target.closest('.admin-order-quick-actions, a, button, form, input, select, textarea, label')) {
            return;
        }

        if (window.getSelection && window.getSelection().toString().trim() !== '') {
            return;
        }

        const row = event.target.closest('tr.du-order-row-clickable[data-href]');
        if (!row) {
            return;
        }

        const targetHref = row.dataset.href;
        if (!targetHref) {
            return;
        }

        if (event.metaKey || event.ctrlKey) {
            window.open(targetHref, '_blank', 'noopener');
            return;
        }

        window.location.href = targetHref;
    });

    queueContainer.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const row = event.target.closest('tr.du-order-row-clickable[data-href]');
        if (!row || event.target !== row) {
            return;
        }

        event.preventDefault();
        if (row.dataset.href) {
            window.location.href = row.dataset.href;
        }
    });

    window.addEventListener('popstate', () => {
        const currentUrl = window.location.href;
        const parsed = new URL(currentUrl, window.location.origin);
        const nextStatus = parsed.searchParams.get('status') ?? '';

        syncFormFromUrl(currentUrl);
        setActiveStatusUI(nextStatus);
        loadOrders(currentUrl, { pushHistory: false });
    });

    window.addEventListener('resize', () => {
        positionIndicator(getActiveTab(), true);
    });

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            positionIndicator(getActiveTab(), true);
        });
    }

    toggleClearButton();
    positionIndicator(getActiveTab(), true);
    bindQueueForms();
})();
