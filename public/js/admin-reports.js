(() => {
    const tabsContainer = document.querySelector('[data-report-period-tabs]');
    const indicator = document.querySelector('[data-report-pill-indicator]');
    const summaryContainer = document.querySelector('[data-reports-summary-container]');
    const tableContainer = document.querySelector('[data-reports-table-container]');
    const filterForm = document.querySelector('[data-report-filter-form]');
    const periodInput = document.querySelector('[data-report-period-input]');
    const startDateInput = document.querySelector('[data-report-start-date]');
    const endDateInput = document.querySelector('[data-report-end-date]');
    const paymentSelect = document.querySelector('[data-report-payment-select]');
    const periodLabelEl = document.querySelector('[data-report-period-label]');
    const exportCsvBtn = document.querySelector('[data-report-export-csv]');
    const exportPdfBtn = document.querySelector('[data-report-export-pdf]');

    if (!tabsContainer || !summaryContainer || !tableContainer || !filterForm) {
        return;
    }

    const tabs = Array.from(tabsContainer.querySelectorAll('[data-report-period-tab]'));
    let activeController = null;

    const getActiveTab = () => tabs.find((tab) => tab.classList.contains('is-selected')) || null;

    const positionIndicator = (targetTab, immediate = false) => {
        if (!indicator) {
            return;
        }

        if (!targetTab) {
            tabsContainer.classList.remove('has-indicator');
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

    const setActivePeriodUI = (nextPeriod, { immediate = false } = {}) => {
        const normalized = nextPeriod || 'month';

        if (periodInput) {
            periodInput.value = normalized;
        }

        let selectedTab = null;

        tabs.forEach((tab) => {
            const isMatch = (tab.dataset.period ?? '') === normalized;
            tab.classList.toggle('is-selected', isMatch);

            if (isMatch) {
                tab.setAttribute('aria-current', 'page');
                selectedTab = tab;
            } else {
                tab.removeAttribute('aria-current');
            }
        });

        positionIndicator(selectedTab, immediate);

        if (selectedTab) {
            selectedTab.scrollIntoView({
                behavior: immediate ? 'auto' : 'smooth',
                block: 'nearest',
                inline: 'nearest',
            });
        }
    };

    const syncTabLinks = () => {
        const paymentValue = paymentSelect ? paymentSelect.value.trim() : '';

        tabs.forEach((tab) => {
            const tabUrl = new URL(tab.href, window.location.origin);
            const tabPeriod = tab.dataset.period ?? 'month';

            tabUrl.search = '';
            tabUrl.searchParams.set('period', tabPeriod);
            if (paymentValue !== '') {
                tabUrl.searchParams.set('payment_method', paymentValue);
            }

            tab.href = tabUrl.toString();
        });
    };

    const buildUrl = (overridePeriod = null) => {
        const action = filterForm.getAttribute('action') || window.location.pathname;
        const url = new URL(action, window.location.origin);
        const period = overridePeriod ?? (periodInput ? periodInput.value : 'month');
        const paymentValue = paymentSelect ? paymentSelect.value.trim() : '';

        url.searchParams.set('period', period);

        if (period === 'custom') {
            if (startDateInput && startDateInput.value.trim() !== '') {
                url.searchParams.set('start_date', startDateInput.value.trim());
            }
            if (endDateInput && endDateInput.value.trim() !== '') {
                url.searchParams.set('end_date', endDateInput.value.trim());
            }
        }

        if (paymentValue !== '') {
            url.searchParams.set('payment_method', paymentValue);
        }

        return url.toString();
    };

    const syncFormFromUrl = (urlString) => {
        const parsed = new URL(urlString, window.location.origin);
        const period = parsed.searchParams.get('period') || 'month';
        const start = parsed.searchParams.get('start_date') ?? '';
        const end = parsed.searchParams.get('end_date') ?? '';
        const payment = parsed.searchParams.get('payment_method') ?? '';

        if (periodInput) {
            periodInput.value = period;
        }
        if (startDateInput) {
            startDateInput.value = start;
        }
        if (endDateInput) {
            endDateInput.value = end;
        }
        if (paymentSelect) {
            paymentSelect.value = payment;
        }

        setActivePeriodUI(period, { immediate: true });
        syncTabLinks();
    };

    const loadReport = async (url, { pushHistory = true } = {}) => {
        if (activeController) {
            activeController.abort();
        }

        activeController = new AbortController();
        summaryContainer.classList.add('is-loading');
        tableContainer.classList.add('is-loading');
        tableContainer.setAttribute('aria-busy', 'true');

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

            if (typeof data.summaryHtml !== 'string' || typeof data.tableHtml !== 'string') {
                throw new Error('Invalid partial response');
            }

            if (pushHistory) {
                window.history.pushState({ url }, '', url);
            }

            if (periodLabelEl && typeof data.periodLabel === 'string') {
                periodLabelEl.textContent = `Periode aktif: ${data.periodLabel}`;
            }

            if (startDateInput && typeof data.startDate === 'string') {
                startDateInput.value = data.startDate;
            }

            if (endDateInput && typeof data.endDate === 'string') {
                endDateInput.value = data.endDate;
            }

            if (exportCsvBtn && (typeof data.excelUrl === 'string' || typeof data.csvUrl === 'string')) {
                exportCsvBtn.href = data.excelUrl || data.csvUrl;
            }

            if (exportPdfBtn && typeof data.pdfUrl === 'string') {
                exportPdfBtn.href = data.pdfUrl;
            }

            setActivePeriodUI(data.activePeriod ?? 'month');
            syncTabLinks();

            summaryContainer.innerHTML = data.summaryHtml;
            summaryContainer.classList.remove('is-loading');

            tableContainer.classList.add('is-entering');
            tableContainer.innerHTML = data.tableHtml;
            tableContainer.classList.remove('is-loading');
            tableContainer.removeAttribute('aria-busy');
            void tableContainer.offsetHeight;

            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => {
                    tableContainer.classList.remove('is-entering');
                });
            });

            if (typeof window.duRefreshLazyObserver === 'function') {
                window.duRefreshLazyObserver(tableContainer);
            }
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return;
            }

            summaryContainer.classList.remove('is-loading');
            tableContainer.classList.remove('is-loading');
            tableContainer.removeAttribute('aria-busy');
            window.location.href = url;
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            const nextPeriod = tab.dataset.period ?? 'month';
            setActivePeriodUI(nextPeriod);
            const targetUrl = buildUrl(nextPeriod);
            loadReport(targetUrl, { pushHistory: true });
        });
    });

    const handleDateChange = () => {
        setActivePeriodUI('custom');
        const targetUrl = buildUrl('custom');
        loadReport(targetUrl, { pushHistory: true });
    };

    if (startDateInput) {
        startDateInput.addEventListener('change', handleDateChange);
    }

    if (endDateInput) {
        endDateInput.addEventListener('change', handleDateChange);
    }

    if (paymentSelect) {
        paymentSelect.addEventListener('change', () => {
            const targetUrl = buildUrl();
            loadReport(targetUrl, { pushHistory: true });
        });
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadReport(buildUrl(), { pushHistory: true });
    });

    tableContainer.addEventListener('click', (event) => {
        const paginationLink = event.target.closest('.du-pagination-nav a');
        if (paginationLink) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            loadReport(paginationLink.href, { pushHistory: true });
            return;
        }

        if (event.target.closest('a, button, form, input, select, textarea, label')) {
            return;
        }

        if (window.getSelection && window.getSelection().toString().trim() !== '') {
            return;
        }

        const row = event.target.closest('tr.du-report-row-clickable[data-href]');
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

    tableContainer.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const row = event.target.closest('tr.du-report-row-clickable[data-href]');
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
        syncFormFromUrl(currentUrl);
        loadReport(currentUrl, { pushHistory: false });
    });

    window.addEventListener('resize', () => {
        positionIndicator(getActiveTab(), true);
    });

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            positionIndicator(getActiveTab(), true);
        });
    }

    syncTabLinks();
    positionIndicator(getActiveTab(), true);
})();
