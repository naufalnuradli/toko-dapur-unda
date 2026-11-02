const searchInputs = [...document.querySelectorAll('[data-product-search]')];
const categoryButtons = [...document.querySelectorAll('button[data-category]')];
const productCards = [...document.querySelectorAll('[data-product-card]')];
const productGrid = document.querySelector('.product-grid');
const productGridViewport = document.querySelector('.product-grid-viewport');
const productGridHint = document.querySelector('[data-product-grid-hint]');
const emptyState = document.querySelector('[data-empty-state]');
const navigationLinks = [...document.querySelectorAll('.primary-nav a, .desktop-notification-link, .mobile-bottom-nav a')];
const mobileBottomNavigation = document.querySelector('.mobile-bottom-nav');
const interactiveCardElements = 'a, button, input, select, textarea, [role="button"], [role="link"]';
const entranceElements = [
    ...document.querySelectorAll('.hero, .catalog-heading, .catalog-tools, .product-card'),
];

let activeCategory = 'all';
let searchTerm = '';
let lastNavigationScrollY = window.scrollY;
let scrollUpdatePending = false;
let productGridPageSize = 0;

function arrangeProductCards() {
    if (!productGrid) {
        return;
    }

    const pageSize = window.matchMedia('(max-width: 820px)').matches ? 4 : 8;
    if (pageSize === productGridPageSize) {
        return;
    }

    const focusedElement = productGrid.contains(document.activeElement) ? document.activeElement : null;
    const pages = [];

    for (let index = 0; index < productCards.length; index += pageSize) {
        const page = document.createElement('div');
        page.className = 'product-grid-page';
        page.setAttribute('role', 'group');
        page.setAttribute('aria-label', `Grup produk ${pages.length + 1}`);

        productCards.slice(index, index + pageSize).forEach((card) => {
            page.append(card);
        });

        pages.push(page);
    }

    productGrid.replaceChildren(...pages);
    productGrid.scrollLeft = 0;
    productGridPageSize = pageSize;

    if (focusedElement instanceof HTMLElement) {
        focusedElement.focus({ preventScroll: true });
    }

    updateProductGridPages();
}

function updateProductGridPages() {
    if (!productGrid) {
        return;
    }

    const pages = [...productGrid.children];
    let visiblePageCount = 0;

    pages.forEach((page) => {
        const hasVisibleProduct = page.querySelector('[data-product-card]:not([hidden])') !== null;
        page.hidden = !hasVisibleProduct;

        if (hasVisibleProduct) {
            visiblePageCount += 1;
        }
    });

    if (productGridHint) {
        productGridHint.hidden = visiblePageCount < 2;
    }
}

function updateMobileNavigationVisibility() {
    if (!mobileBottomNavigation) {
        return;
    }

    if (!window.matchMedia('(max-width: 820px)').matches) {
        mobileBottomNavigation.classList.remove('is-hidden');
        lastNavigationScrollY = window.scrollY;

        return;
    }

    const currentScrollY = Math.max(0, window.scrollY);
    if (currentScrollY <= 24) {
        mobileBottomNavigation.classList.remove('is-hidden');
        lastNavigationScrollY = currentScrollY;

        return;
    }

    const scrollDelta = currentScrollY - lastNavigationScrollY;
    if (Math.abs(scrollDelta) >= 12) {
        mobileBottomNavigation.classList.toggle('is-hidden', scrollDelta > 0);
        lastNavigationScrollY = currentScrollY;
    }
}

function scheduleMobileNavigationVisibilityUpdate() {
    if (scrollUpdatePending) {
        return;
    }

    scrollUpdatePending = true;
    window.requestAnimationFrame(() => {
        updateMobileNavigationVisibility();
        scrollUpdatePending = false;
    });
}

function updateActiveNavigation() {
    const activeLocation = `${window.location.pathname}${window.location.hash}`;

    navigationLinks.forEach((link) => {
        const linkLocation = `${new URL(link.href).pathname}${new URL(link.href).hash}`;
        const isActive = activeLocation === linkLocation;

        link.classList.toggle('is-active', isActive);
        if (isActive) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

updateActiveNavigation();
updateMobileNavigationVisibility();
arrangeProductCards();
window.addEventListener('hashchange', updateActiveNavigation);
window.addEventListener('scroll', scheduleMobileNavigationVisibilityUpdate, { passive: true });
window.addEventListener('resize', scheduleMobileNavigationVisibilityUpdate);
window.addEventListener('resize', arrangeProductCards);

productGridViewport?.addEventListener('keydown', (event) => {
    if (event.target !== productGridViewport || !['ArrowLeft', 'ArrowRight'].includes(event.key)) {
        return;
    }

    event.preventDefault();
    productGridViewport.scrollBy({
        left: (event.key === 'ArrowRight' ? 1 : -1) * productGridViewport.clientWidth,
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });
});

navigationLinks.forEach((link) => {
    link.addEventListener('click', () => {
        const linkLocation = new URL(link.href);
        if (linkLocation.pathname === window.location.pathname && linkLocation.hash === window.location.hash) {
            updateActiveNavigation();
        }
    });
});

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && entranceElements.length > 0) {
    const pendingEntranceAnimations = new Set(entranceElements);
    const finishEntranceAnimation = (event) => {
        if (event.animationName !== 'homepage-fade-up') {
            return;
        }

        pendingEntranceAnimations.delete(event.currentTarget);

        if (pendingEntranceAnimations.size === 0) {
            document.body.classList.remove('homepage-entrance');
        }
    };

    entranceElements.forEach((element) => {
        element.addEventListener('animationend', finishEntranceAnimation);
        element.addEventListener('animationcancel', finishEntranceAnimation);
    });

    document.body.classList.add('homepage-entrance');
}

productCards.forEach((card) => {
    card.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        document.body.classList.remove('homepage-entrance');

        if (event.target.closest(interactiveCardElements)) {
            return;
        }

        window.location.assign(card.dataset.productUrl);
    });
});

function filterProducts() {
    let visibleProducts = 0;

    productCards.forEach((card) => {
        const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
        const matchesSearch = card.dataset.productName.toLowerCase().includes(searchTerm);
        const isVisible = matchesCategory && matchesSearch;

        card.hidden = !isVisible;
        card.inert = !isVisible;

        if (isVisible) {
            card.removeAttribute('aria-hidden');
        } else {
            card.setAttribute('aria-hidden', 'true');
        }

        if (isVisible) {
            visibleProducts += 1;
        }
    });

    if (emptyState) {
        emptyState.hidden = visibleProducts > 0;
    }

    updateProductGridPages();
}

searchInputs.forEach((input) => {
    input.addEventListener('input', () => {
        searchTerm = input.value.trim().toLowerCase();
        searchInputs.forEach((otherInput) => {
            if (otherInput !== input) {
                otherInput.value = input.value;
            }
        });
        filterProducts();
    });
});

categoryButtons.forEach((button) => {
    button.addEventListener('click', () => {
        activeCategory = button.dataset.category;
        categoryButtons.forEach((categoryButton) => {
            const isSelected = categoryButton === button;
            categoryButton.classList.toggle('is-selected', isSelected);
            categoryButton.setAttribute('aria-pressed', String(isSelected));
        });
        filterProducts();
    });
});
