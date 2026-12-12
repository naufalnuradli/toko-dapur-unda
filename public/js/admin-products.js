(() => {
    const tabsContainer = document.querySelector('[data-products-tabs]');
    const indicator = document.querySelector('[data-products-tab-indicator]');
    const tableContainer = document.querySelector('[data-products-table-container]');
    const filterForm = document.querySelector('[data-products-filter-form]');
    const categoryInput = document.querySelector('[data-products-category-input]');
    const searchInput = document.querySelector('[data-products-search-input]');
    const searchClearBtn = document.querySelector('[data-products-search-clear]');
    const stockSelect = document.querySelector('[data-products-stock-select]');
    const sortSelect = document.querySelector('[data-products-sort-select]');
    const stockFilterCards = Array.from(document.querySelectorAll('[data-stock-filter-card]'));

    if (!tabsContainer || !tableContainer) {
        return;
    }

    const tabs = Array.from(tabsContainer.querySelectorAll('[data-product-tab]'));
    let activeController = null;
    let searchDebounceTimer = null;

    const toggleClearButton = () => {
        if (!searchClearBtn || !searchInput) {
            return;
        }

        searchClearBtn.classList.toggle('is-visible', searchInput.value.trim() !== '');
    };

    const syncStockFilterCards = (activeStockStatus) => {
        const normalized = activeStockStatus ?? '';
        stockFilterCards.forEach((card) => {
            const isMatch = (card.dataset.stockFilterCard ?? '') === normalized && normalized !== '';
            card.classList.toggle('is-active', isMatch);
            card.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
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

    const setActiveCategoryUI = (nextCategory, { immediate = false } = {}) => {
        const normalized = nextCategory ?? '';

        if (categoryInput) {
            categoryInput.value = normalized;
        }

        let selectedTab = null;

        tabs.forEach((tab) => {
            const isMatch = (tab.dataset.category ?? '') === normalized;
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
            const tabCategory = tab.dataset.category ?? '';

            tabUrl.search = '';
            ['search', 'stock_status', 'sort'].forEach((param) => {
                const value = parsed.searchParams.get(param);
                if (value !== null && value.trim() !== '' && !(param === 'sort' && value.trim() === 'name_asc')) {
                    tabUrl.searchParams.set(param, value.trim());
                }
            });

            if (tabCategory !== '') {
                tabUrl.searchParams.set('category', tabCategory);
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
            const key = tab.dataset.category ?? '';
            const badge = tab.querySelector('[data-product-tab-count]');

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

    const buildUrlFromForm = (overrideCategory = null, resetPage = true) => {
        const action = filterForm ? filterForm.getAttribute('action') || window.location.pathname : window.location.pathname;
        const url = new URL(action, window.location.origin);

        if (filterForm) {
            const formData = new FormData(filterForm);
            formData.forEach((value, key) => {
                const stringValue = String(value).trim();
                if (
                    stringValue !== ''
                    && key !== 'category'
                    && !(key === 'sort' && stringValue === 'name_asc')
                    && !(resetPage && key === 'page')
                ) {
                    url.searchParams.set(key, stringValue);
                }
            });
        }

        const categoryValue = overrideCategory !== null ? overrideCategory : (categoryInput ? categoryInput.value : '');
        if (categoryValue !== '') {
            url.searchParams.set('category', categoryValue);
        }

        return url.toString();
    };

    const syncFormFromUrl = (urlString) => {
        if (!filterForm) {
            return;
        }

        const parsed = new URL(urlString, window.location.origin);
        const searchField = filterForm.querySelector('input[name="search"]');
        const stockField = filterForm.querySelector('select[name="stock_status"]');
        const sortField = filterForm.querySelector('select[name="sort"]');

        if (searchField) {
            searchField.value = parsed.searchParams.get('search') ?? '';
        }
        if (stockField) {
            stockField.value = parsed.searchParams.get('stock_status') ?? '';
        }
        if (sortField) {
            sortField.value = parsed.searchParams.get('sort') ?? 'name_asc';
        }

        syncStockFilterCards(parsed.searchParams.get('stock_status') ?? '');
        toggleClearButton();
    };

    const loadProducts = async (url, { pushHistory = true } = {}) => {
        if (activeController) {
            activeController.abort();
        }

        activeController = new AbortController();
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

            if (typeof data.html !== 'string') {
                throw new Error('Invalid partial response');
            }

            if (pushHistory) {
                window.history.pushState({ url }, '', url);
            }

            setActiveCategoryUI(data.selectedCategory ?? '');
            syncStockFilterCards(data.selectedStockStatus ?? (stockSelect ? stockSelect.value : ''));
            updateTabCounts(data.counts);
            syncTabLinks(url);

            tableContainer.classList.add('is-entering');
            tableContainer.innerHTML = data.html;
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
            const nextCategory = tab.dataset.category ?? '';
            const targetUrl = buildUrlFromForm(nextCategory, true);

            setActiveCategoryUI(nextCategory);
            loadProducts(targetUrl, { pushHistory: true });
        });
    });

    if (filterForm) {
        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            const targetUrl = buildUrlFromForm(null, true);
            loadProducts(targetUrl, { pushHistory: true });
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
                loadProducts(targetUrl, { pushHistory: true });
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
            loadProducts(targetUrl, { pushHistory: true });
        });
    }

    if (stockSelect) {
        stockSelect.addEventListener('change', () => {
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            syncStockFilterCards(stockSelect.value);
            const targetUrl = buildUrlFromForm(null, true);
            loadProducts(targetUrl, { pushHistory: true });
        });
    }

    stockFilterCards.forEach((card) => {
        const activateCard = () => {
            if (!stockSelect) {
                return;
            }

            const cardStatus = card.dataset.stockFilterCard ?? '';
            const nextStatus = stockSelect.value === cardStatus ? '' : cardStatus;

            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }

            stockSelect.value = nextStatus;
            syncStockFilterCards(nextStatus);
            const targetUrl = buildUrlFromForm(null, true);
            loadProducts(targetUrl, { pushHistory: true });
        };

        card.addEventListener('click', activateCard);
        card.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }
            event.preventDefault();
            activateCard();
        });
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            if (searchDebounceTimer) {
                window.clearTimeout(searchDebounceTimer);
            }
            const targetUrl = buildUrlFromForm(null, true);
            loadProducts(targetUrl, { pushHistory: true });
        });
    }

    tableContainer.addEventListener('click', (event) => {
        const paginationLink = event.target.closest('.admin-pagination a, .du-pagination-nav a');
        if (!paginationLink) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        loadProducts(paginationLink.href, { pushHistory: true });
    });

    tableContainer.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm-delete]');
        if (!form) {
            return;
        }

        if (!window.confirm(`Hapus produk "${form.dataset.confirmDelete}"?`)) {
            event.preventDefault();
        }
    });

    window.addEventListener('popstate', () => {
        const currentUrl = window.location.href;
        const parsed = new URL(currentUrl, window.location.origin);
        const nextCategory = parsed.searchParams.get('category') ?? '';

        syncFormFromUrl(currentUrl);
        setActiveCategoryUI(nextCategory);
        loadProducts(currentUrl, { pushHistory: false });
    });

    window.addEventListener('resize', () => {
        positionIndicator(getActiveTab(), true);
    });

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => {
            positionIndicator(getActiveTab(), true);
        });
    }

    syncStockFilterCards(stockSelect ? stockSelect.value : '');
    toggleClearButton();
    positionIndicator(getActiveTab(), true);
})();

(() => {
    const productForm = document.querySelector('[data-product-form]');
    if (!productForm) {
        return;
    }

    const categorySelect = productForm.querySelector('[data-product-category-select]');
    const newCategoryWrap = productForm.querySelector('[data-product-new-category-wrap]');
    const newCategoryInput = productForm.querySelector('[data-product-new-category-input]');

    const imageInput = productForm.querySelector('[data-product-image-input]');
    const dropzone = productForm.querySelector('[data-product-dropzone]');
    const uploadEmpty = productForm.querySelector('[data-product-upload-empty]');
    const uploadPreview = productForm.querySelector('[data-product-upload-preview]');
    const previewImg = productForm.querySelector('[data-product-preview-img]');
    const previewName = productForm.querySelector('[data-product-preview-name]');
    const previewSize = productForm.querySelector('[data-product-preview-size]');
    const changeBtn = productForm.querySelector('[data-product-change-image]');
    const removeBtn = productForm.querySelector('[data-product-remove-image]');
    const uploadError = productForm.querySelector('[data-product-upload-error]');

    let activeObjectUrl = null;
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxFileSize = 2 * 1024 * 1024;

    const syncNewCategoryState = ({ focusOnOpen = false } = {}) => {
        if (!categorySelect || !newCategoryWrap || !newCategoryInput) {
            return;
        }

        const isNew = categorySelect.value === '__new__';
        newCategoryWrap.classList.toggle('is-open', isNew);
        newCategoryInput.required = isNew;

        if (isNew && focusOnOpen) {
            window.setTimeout(() => {
                newCategoryInput.focus();
            }, 120);
        }
    };

    if (categorySelect) {
        categorySelect.addEventListener('change', () => {
            syncNewCategoryState({ focusOnOpen: true });
        });
        syncNewCategoryState({ focusOnOpen: false });
    }

    const formatFileSize = (bytes) => {
        if (bytes < 1024) {
            return `${bytes} B`;
        }
        if (bytes < 1024 * 1024) {
            return `${(bytes / 1024).toFixed(1)} KB`;
        }
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const showUploadError = (message) => {
        if (!uploadError) {
            return;
        }
        uploadError.textContent = message;
        uploadError.hidden = !message;
    };

    const clearPreview = () => {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
        if (imageInput) {
            imageInput.value = '';
        }
        if (previewImg) {
            previewImg.removeAttribute('src');
        }
        if (uploadPreview) {
            uploadPreview.hidden = true;
        }
        if (uploadEmpty) {
            uploadEmpty.hidden = false;
        }
    };

    const handleSelectedFile = (file) => {
        if (!file) {
            clearPreview();
            return;
        }

        const isValidType = allowedTypes.includes(file.type)
            || /\.(jpe?g|png|webp)$/i.test(file.name);

        if (!isValidType) {
            clearPreview();
            showUploadError('Format gambar harus JPG, PNG, atau WebP.');
            return;
        }

        if (file.size > maxFileSize) {
            clearPreview();
            showUploadError('Ukuran gambar maksimal 2 MB.');
            return;
        }

        showUploadError('');

        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
        }
        activeObjectUrl = URL.createObjectURL(file);

        if (previewImg) {
            previewImg.src = activeObjectUrl;
        }
        if (previewName) {
            previewName.textContent = file.name;
        }
        if (previewSize) {
            previewSize.textContent = formatFileSize(file.size);
        }
        if (uploadEmpty) {
            uploadEmpty.hidden = true;
        }
        if (uploadPreview) {
            uploadPreview.hidden = false;
        }
    };

    if (dropzone && imageInput) {
        dropzone.addEventListener('click', (event) => {
            if (event.target.closest('[data-product-change-image], [data-product-remove-image]')) {
                return;
            }
            if (uploadPreview && !uploadPreview.hidden && event.target.closest('[data-product-upload-preview]')) {
                return;
            }
            imageInput.click();
        });

        dropzone.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }
            if (event.target !== dropzone) {
                return;
            }
            event.preventDefault();
            imageInput.click();
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (!dropzone.contains(event.relatedTarget)) {
                    dropzone.classList.remove('is-dragover');
                }
            });
        });

        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            event.stopPropagation();
            dropzone.classList.remove('is-dragover');

            const files = event.dataTransfer?.files;
            if (!files || files.length === 0) {
                return;
            }

            const file = files[0];
            if (typeof DataTransfer !== 'undefined') {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                imageInput.files = transfer.files;
            }

            handleSelectedFile(file);
        });

        imageInput.addEventListener('change', () => {
            const file = imageInput.files?.[0] ?? null;
            handleSelectedFile(file);
        });
    }

    if (changeBtn && imageInput) {
        changeBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            imageInput.click();
        });
    }

    if (removeBtn) {
        removeBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            showUploadError('');
            clearPreview();
        });
    }
})();

