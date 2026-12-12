(function () {
    'use strict';

    function initCommonCustomerControls() {
        document.addEventListener('submit', function (event) {
            var form = event.target.closest('form[data-du-admin-cust-confirm]');
            if (!form) {
                return;
            }

            var message = form.getAttribute('data-du-admin-cust-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
                return;
            }

            var submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
            }
        });

        var toggleButtons = document.querySelectorAll('[data-du-admin-cust-password-toggle]');
        toggleButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-du-admin-cust-password-toggle');
                if (!targetId) {
                    return;
                }

                var input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                var isCurrentlyPassword = input.type === 'password';
                input.type = isCurrentlyPassword ? 'text' : 'password';

                button.classList.toggle('is-visible', isCurrentlyPassword);
                button.setAttribute('aria-pressed', isCurrentlyPassword ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    isCurrentlyPassword ? 'Sembunyikan password' : 'Tampilkan password'
                );
            });
        });
    }

    function initCustomerIndexAjax() {
        var tableContainer = document.querySelector('[data-customers-table-container]');
        if (!tableContainer) {
            return;
        }

        var filterForm = document.querySelector('[data-customers-filter-form]');
        var searchInput = document.querySelector('[data-customers-search-input]');
        var searchClearBtn = document.querySelector('[data-customers-search-clear]');
        var statusSelect = document.querySelector('[data-customers-status-select]');
        var sortSelect = document.querySelector('[data-customers-sort-select]');
        var statusCards = Array.from(document.querySelectorAll('[data-customer-status-card]'));

        var activeController = null;
        var searchDebounceTimer = null;

        var toggleClearButton = function () {
            if (!searchClearBtn || !searchInput) {
                return;
            }

            searchClearBtn.classList.toggle('is-visible', searchInput.value.trim() !== '');
        };

        var syncStatusCards = function (activeStatus) {
            var normalized = activeStatus || 'all';
            statusCards.forEach(function (card) {
                var isMatch = (card.getAttribute('data-customer-status-card') || 'all') === normalized;
                card.classList.toggle('is-active', isMatch);
                card.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
            });
        };

        var bindRowActionStopPropagation = function () {
            var actionBoxes = tableContainer.querySelectorAll('.du-admin-cust-actions, .du-admin-cust-wa-btn');
            actionBoxes.forEach(function (el) {
                el.addEventListener('click', function (event) {
                    event.stopPropagation();
                });
            });

            var actionForms = tableContainer.querySelectorAll('.du-admin-cust-actions form');
            actionForms.forEach(function (form) {
                form.addEventListener('click', function (event) {
                    event.stopPropagation();
                });
            });
        };

        var buildUrlFromForm = function (resetPage) {
            if (resetPage === undefined) {
                resetPage = true;
            }

            var action = filterForm
                ? filterForm.getAttribute('action') || window.location.pathname
                : window.location.pathname;
            var url = new URL(action, window.location.origin);

            if (filterForm) {
                var formData = new FormData(filterForm);
                formData.forEach(function (value, key) {
                    var stringValue = String(value).trim();
                    if (
                        stringValue !== ''
                        && !(key === 'status' && stringValue === 'all')
                        && !(key === 'sort' && stringValue === 'latest')
                        && !(resetPage && key === 'page')
                    ) {
                        url.searchParams.set(key, stringValue);
                    }
                });
            }

            return url.toString();
        };

        var syncFormFromUrl = function (urlString) {
            if (!filterForm) {
                return;
            }

            var parsed = new URL(urlString, window.location.origin);

            if (searchInput) {
                searchInput.value = parsed.searchParams.get('search') || '';
            }
            if (statusSelect) {
                statusSelect.value = parsed.searchParams.get('status') || 'all';
            }
            if (sortSelect) {
                sortSelect.value = parsed.searchParams.get('sort') || 'latest';
            }

            syncStatusCards(parsed.searchParams.get('status') || 'all');
            toggleClearButton();
        };

        var loadCustomers = async function (url, options) {
            var pushHistory = !options || options.pushHistory !== false;

            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            tableContainer.classList.add('is-loading');
            tableContainer.setAttribute('aria-busy', 'true');

            try {
                var response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    signal: activeController.signal,
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                var data = await response.json();

                if (typeof data.html !== 'string') {
                    throw new Error('Invalid partial response');
                }

                if (pushHistory) {
                    window.history.pushState({ url: url }, '', url);
                }

                syncStatusCards(data.status || (statusSelect ? statusSelect.value : 'all'));

                tableContainer.classList.add('is-entering');
                tableContainer.innerHTML = data.html;
                tableContainer.classList.remove('is-loading');
                tableContainer.removeAttribute('aria-busy');
                void tableContainer.offsetHeight;

                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        tableContainer.classList.remove('is-entering');
                    });
                });

                bindRowActionStopPropagation();
                if (typeof window.duRefreshLazyObserver === 'function') {
                    window.duRefreshLazyObserver(tableContainer);
                }
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }

                tableContainer.classList.remove('is-loading');
                tableContainer.removeAttribute('aria-busy');
                window.location.href = url;
            }
        };

        if (filterForm) {
            filterForm.addEventListener('submit', function (event) {
                event.preventDefault();
                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }
                loadCustomers(buildUrlFromForm(true), { pushHistory: true });
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                toggleClearButton();
                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }
                searchDebounceTimer = window.setTimeout(function () {
                    loadCustomers(buildUrlFromForm(true), { pushHistory: true });
                }, 300);
            });
        }

        if (searchClearBtn && searchInput) {
            searchClearBtn.addEventListener('click', function () {
                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }
                searchInput.value = '';
                toggleClearButton();
                searchInput.focus();
                loadCustomers(buildUrlFromForm(true), { pushHistory: true });
            });
        }

        if (statusSelect) {
            statusSelect.addEventListener('change', function () {
                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }
                syncStatusCards(statusSelect.value);
                loadCustomers(buildUrlFromForm(true), { pushHistory: true });
            });
        }

        statusCards.forEach(function (card) {
            var activateCard = function () {
                var nextStatus = card.getAttribute('data-customer-status-card') || 'all';

                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }

                if (statusSelect) {
                    statusSelect.value = nextStatus;
                }

                syncStatusCards(nextStatus);
                loadCustomers(buildUrlFromForm(true), { pushHistory: true });
            };

            card.addEventListener('click', activateCard);
            card.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter' && event.key !== ' ') {
                    return;
                }
                event.preventDefault();
                activateCard();
            });
        });

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                if (searchDebounceTimer) {
                    window.clearTimeout(searchDebounceTimer);
                }
                loadCustomers(buildUrlFromForm(true), { pushHistory: true });
            });
        }

        tableContainer.addEventListener('click', function (event) {
            var paginationLink = event.target.closest('.admin-pagination a, .du-pagination-nav a');
            if (paginationLink) {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                event.preventDefault();
                loadCustomers(paginationLink.href, { pushHistory: true });
                return;
            }

            if (event.target.closest('.du-admin-cust-actions, a, button, form, input, select, textarea, label')) {
                return;
            }

            if (window.getSelection && window.getSelection().toString().trim() !== '') {
                return;
            }

            var row = event.target.closest('tr.du-cust-row-clickable[data-href]');
            if (!row) {
                return;
            }

            var targetHref = row.dataset.href;
            if (!targetHref) {
                return;
            }

            if (event.metaKey || event.ctrlKey) {
                window.open(targetHref, '_blank', 'noopener');
                return;
            }

            window.location.href = targetHref;
        });

        tableContainer.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            var row = event.target.closest('tr.du-cust-row-clickable[data-href]');
            if (!row || event.target !== row) {
                return;
            }

            event.preventDefault();
            if (row.dataset.href) {
                window.location.href = row.dataset.href;
            }
        });

        window.addEventListener('popstate', function () {
            var currentUrl = window.location.href;
            syncFormFromUrl(currentUrl);
            loadCustomers(currentUrl, { pushHistory: false });
        });

        syncStatusCards(statusSelect ? statusSelect.value : 'all');
        toggleClearButton();
        bindRowActionStopPropagation();
    }

    function initAdminCustomers() {
        initCommonCustomerControls();
        initCustomerIndexAjax();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminCustomers);
    } else {
        initAdminCustomers();
    }
})();
