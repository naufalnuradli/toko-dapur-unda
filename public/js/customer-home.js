const searchInputs = [...document.querySelectorAll('[data-product-search]')];
const categoryList = document.querySelector('.category-list');
const categoryTabIndicator = document.querySelector('[data-category-tab-indicator]');
const categoryPillButtons = [...document.querySelectorAll('.category-list .category-button[data-category]')];
const featuredCategoryButtons = [...document.querySelectorAll('button[data-featured-category][data-category]')];
const categoryButtons = [...document.querySelectorAll('button[data-category]')];
const productCards = [...document.querySelectorAll('[data-product-card]')];
const productGrid = document.querySelector('.product-grid');
const productGridViewport = document.querySelector('.product-grid-viewport');
const productGridHint = document.querySelector('[data-product-grid-hint]');
const emptyState = document.querySelector('[data-empty-state]');
const siteHeader = document.querySelector('.site-header');
const navigationLinks = [...document.querySelectorAll('.primary-nav a, .desktop-notification-link, .mobile-bottom-nav a')];
const samePageAnchorLinks = [...document.querySelectorAll('a[href*="#"]')];
const sectionNavLinks = [...document.querySelectorAll('[data-nav-section]')];
const trackedSectionIds = new Set(
    sectionNavLinks
        .map((link) => link.dataset.navSection)
        .filter(Boolean)
);
const scrollSections = [...document.querySelectorAll('[data-scroll-section]')].filter((section) =>
    trackedSectionIds.has(section.getAttribute('data-scroll-section'))
);
const mobileBottomNavigation = document.querySelector('.mobile-bottom-nav');
const mobileProfileMenu = document.querySelector('.mobile-profile-menu');
const interactiveCardElements = 'a, button, input, select, textarea, [role="button"], [role="link"]';
const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileViewportQuery = window.matchMedia('(max-width: 820px)');

let activeCategory = 'all';
let searchTerm = '';
let lastNavigationScrollY = window.scrollY;
let scrollUpdatePending = false;
let scrollSpyUpdatePending = false;
let productGridPageSize = 0;
let activeScrollSection = '';
let isProgrammaticScroll = false;
let programmaticUnlockTimer = null;
let scrollIdleUnlockTimer = null;
let categorySwitchTimer = null;

function arrangeProductCards() {
    if (!productGrid) {
        return;
    }

    const pageSize = mobileViewportQuery.matches ? 4 : 8;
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
    if (typeof window.duRefreshCustomerReveal === 'function') {
        window.duRefreshCustomerReveal(productGrid || document);
    }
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

    if (!mobileViewportQuery.matches) {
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

function getNavbarHeight() {
    return siteHeader ? siteHeader.offsetHeight : 80;
}

function getActiveCategoryPill() {
    return categoryPillButtons.find((button) => button.classList.contains('is-selected')) || categoryPillButtons[0] || null;
}

function positionCategoryIndicator(targetButton, immediate = false) {
    if (!categoryList || !categoryTabIndicator || !targetButton) {
        return;
    }

    if (immediate) {
        categoryList.classList.add('is-indicator-immediate');
    }

    categoryTabIndicator.style.width = `${targetButton.offsetWidth}px`;
    categoryTabIndicator.style.height = `${targetButton.offsetHeight}px`;
    categoryTabIndicator.style.transform = `translate3d(${targetButton.offsetLeft}px, ${targetButton.offsetTop}px, 0)`;
    categoryList.classList.add('has-indicator');

    if (immediate) {
        void categoryTabIndicator.offsetWidth;
        categoryList.classList.remove('is-indicator-immediate');
    }
}

function setActiveSectionNav(sectionId) {
    if (!sectionId) {
        return;
    }

    activeScrollSection = sectionId;

    navigationLinks.forEach((link) => {
        const navSection = link.dataset.navSection;
        const isMatch = Boolean(navSection && navSection === sectionId);
        link.classList.toggle('is-active', isMatch);

        if (isMatch) {
            link.setAttribute('aria-current', sectionId === 'beranda' ? 'page' : 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

function syncActiveSectionFromScroll() {
    if (isProgrammaticScroll || scrollSections.length === 0) {
        return;
    }

    const scrollY = window.scrollY;
    if (scrollY <= 36) {
        setActiveSectionNav('beranda');
        return;
    }

    const scrollBottom = scrollY + window.innerHeight;
    const pageHeight = document.documentElement.scrollHeight;
    if (pageHeight - scrollBottom <= 48 && trackedSectionIds.has('faq') && document.getElementById('faq')) {
        setActiveSectionNav('faq');
        return;
    }

    const scrollMarker = scrollY + getNavbarHeight() + 24;
    let matchedSectionId = 'beranda';

    scrollSections.forEach((section) => {
        const sectionTop = section.getBoundingClientRect().top + scrollY;
        const sectionId = section.getAttribute('data-scroll-section');
        if (sectionId && sectionTop <= scrollMarker) {
            matchedSectionId = sectionId;
        }
    });

    setActiveSectionNav(matchedSectionId);
}

function scheduleScrollSpyUpdate() {
    if (scrollSpyUpdatePending) {
        return;
    }

    scrollSpyUpdatePending = true;
    window.requestAnimationFrame(() => {
        syncActiveSectionFromScroll();
        scrollSpyUpdatePending = false;
    });
}

function clearProgrammaticScrollTimers() {
    if (programmaticUnlockTimer !== null) {
        window.clearTimeout(programmaticUnlockTimer);
        programmaticUnlockTimer = null;
    }

    if (scrollIdleUnlockTimer !== null) {
        window.clearTimeout(scrollIdleUnlockTimer);
        scrollIdleUnlockTimer = null;
    }
}

function unlockProgrammaticScroll() {
    if (!isProgrammaticScroll) {
        return;
    }

    isProgrammaticScroll = false;
    clearProgrammaticScrollTimers();
}

function lockProgrammaticScroll(targetSectionId) {
    clearProgrammaticScrollTimers();
    isProgrammaticScroll = true;
    setActiveSectionNav(targetSectionId);

    const maxLockDuration = reducedMotionQuery.matches ? 150 : 1100;
    programmaticUnlockTimer = window.setTimeout(unlockProgrammaticScroll, maxLockDuration);
}

function updateActiveNavigation() {
    if (scrollSections.length > 0) {
        const hashSection = window.location.hash.replace(/^#/, '');
        if (hashSection && scrollSections.some((section) => section.dataset.scrollSection === hashSection)) {
            setActiveSectionNav(hashSection);
            return;
        }

        syncActiveSectionFromScroll();
        return;
    }

    const activeLocation = `${window.location.pathname}${window.location.hash}`;

    navigationLinks.forEach((link) => {
        if (!link.href) {
            return;
        }

        let parsedUrl;
        try {
            parsedUrl = new URL(link.href, window.location.origin);
        } catch (error) {
            return;
        }

        const linkLocation = `${parsedUrl.pathname}${parsedUrl.hash}`;
        const isActive = activeLocation === linkLocation;

        link.classList.toggle('is-active', isActive);
        if (isActive) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

if (mobileProfileMenu) {
    mobileProfileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            mobileProfileMenu.removeAttribute('open');
        });
    });
}

updateActiveNavigation();
updateMobileNavigationVisibility();
arrangeProductCards();
positionCategoryIndicator(getActiveCategoryPill(), true);

if (document.fonts && typeof document.fonts.ready?.then === 'function') {
    document.fonts.ready.then(() => {
        positionCategoryIndicator(getActiveCategoryPill(), true);
    });
}

window.addEventListener('hashchange', updateActiveNavigation);
window.addEventListener('scroll', scheduleMobileNavigationVisibilityUpdate, { passive: true });
window.addEventListener('resize', scheduleMobileNavigationVisibilityUpdate);
window.addEventListener('resize', arrangeProductCards);
window.addEventListener('resize', () => {
    positionCategoryIndicator(getActiveCategoryPill(), true);
    syncActiveSectionFromScroll();
});

productGridViewport?.addEventListener('keydown', (event) => {
    if (event.target !== productGridViewport || !['ArrowLeft', 'ArrowRight'].includes(event.key)) {
        return;
    }

    event.preventDefault();
    productGridViewport.scrollBy({
        left: (event.key === 'ArrowRight' ? 1 : -1) * productGridViewport.clientWidth,
        behavior: reducedMotionQuery.matches ? 'auto' : 'smooth',
    });
});

function resolveTargetSectionId(link, targetElement) {
    if (link.dataset.navSection && trackedSectionIds.has(link.dataset.navSection)) {
        return link.dataset.navSection;
    }

    const ownSection = targetElement.getAttribute('data-scroll-section');
    if (ownSection && trackedSectionIds.has(ownSection)) {
        return ownSection;
    }

    const parentSection = targetElement.closest('[data-scroll-section]')?.getAttribute('data-scroll-section');
    if (parentSection && trackedSectionIds.has(parentSection)) {
        return parentSection;
    }

    return '';
}

const handledAnchorLinks = new Set([...navigationLinks, ...samePageAnchorLinks]);

handledAnchorLinks.forEach((link) => {
    link.addEventListener('click', (event) => {
        if (!link.href) {
            return;
        }

        let linkLocation;
        try {
            linkLocation = new URL(link.href, window.location.origin);
        } catch (error) {
            return;
        }

        const isSamePage = linkLocation.pathname === window.location.pathname;
        if (!isSamePage) {
            return;
        }

        const hasHashOrNavSection = Boolean(linkLocation.hash || link.dataset.navSection);
        if (!hasHashOrNavSection) {
            return;
        }

        const targetId = linkLocation.hash ? linkLocation.hash.slice(1) : 'beranda';
        const targetElement = document.getElementById(targetId);

        if (targetElement) {
            event.preventDefault();

            const targetSectionId = resolveTargetSectionId(link, targetElement);
            if (targetSectionId) {
                lockProgrammaticScroll(targetSectionId);
            }

            targetElement.scrollIntoView({
                behavior: reducedMotionQuery.matches ? 'auto' : 'smooth',
                block: 'start',
            });

            if (linkLocation.hash && window.history?.replaceState) {
                window.history.replaceState(null, '', linkLocation.hash);
            } else if (!linkLocation.hash && window.location.hash && window.history?.replaceState) {
                window.history.replaceState(null, '', window.location.pathname);
            }
        } else if (linkLocation.hash === window.location.hash) {
            updateActiveNavigation();
        }
    });
});

// Deterministic scroll-spy synced with navbar height + 24px offset
if (scrollSections.length > 0) {
    window.addEventListener('scroll', () => {
        if (isProgrammaticScroll) {
            if (scrollIdleUnlockTimer !== null) {
                window.clearTimeout(scrollIdleUnlockTimer);
            }
            scrollIdleUnlockTimer = window.setTimeout(unlockProgrammaticScroll, 140);
            return;
        }

        scheduleScrollSpyUpdate();
    }, { passive: true });

    window.addEventListener('scrollend', unlockProgrammaticScroll, { passive: true });
    window.addEventListener('wheel', unlockProgrammaticScroll, { passive: true });
    window.addEventListener('touchmove', unlockProgrammaticScroll, { passive: true });
    window.addEventListener('keydown', (event) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(event.key)) {
            unlockProgrammaticScroll();
        }
    });
}

// Progressive scroll-based reveal via IntersectionObserver (Customer Pages)
const CUSTOMER_AUTO_REVEAL_SELECTORS = [
    '.bento-card',
    '.order-hero-card',
    '.du-orders-history-item',
    '.checkout-card',
    '.checkout-summary',
    '.checkout-success-card',
    '.cart-page',
    '.product-detail-card',
    '.du-profile-card',
    '.du-notif-card',
    '.du-notif-item',
].join(', ');

let customerRevealObserver = null;

function settleRevealElement(element, delayMs) {
    const settleDelay = Math.max(0, delayMs) + 480;
    let settled = false;

    const markSettled = () => {
        if (settled) {
            return;
        }
        settled = true;
        element.classList.add('is-reveal-settled');
    };

    element.addEventListener('transitionend', (event) => {
        if (event.target === element && (event.propertyName === 'transform' || event.propertyName === 'opacity')) {
            markSettled();
        }
    }, { once: true });

    window.setTimeout(markSettled, settleDelay);
}

function revealElement(element, delayMs) {
    element.style.setProperty('--reveal-delay', `${Math.max(0, delayMs)}ms`);
    element.classList.add('is-revealed');
    settleRevealElement(element, delayMs);
}

function collectCustomerRevealTargets(root = document) {
    const scope = root instanceof Element ? root : document;
    const explicitTargets = [...scope.querySelectorAll('[data-reveal], [data-home-reveal], [data-lazy-reveal]')];
    const autoTargets = [...scope.querySelectorAll(CUSTOMER_AUTO_REVEAL_SELECTORS)].filter((el) => {
        if (el.closest('.hero') || el.closest('header')) {
            return false;
        }
        return true;
    });

    const unique = new Set([...explicitTargets, ...autoTargets]);
    return [...unique];
}

function refreshCustomerReveal(root = document) {
    const targets = collectCustomerRevealTargets(root);
    if (targets.length === 0) {
        return;
    }

    const viewportLimit = (window.innerHeight || document.documentElement.clientHeight || 800) * 0.94;
    const noMotion = reducedMotionQuery.matches || !('IntersectionObserver' in window);

    if (noMotion) {
        targets.forEach((el) => {
            el.classList.add('is-revealed', 'is-reveal-settled');
        });
        return;
    }

    document.documentElement.classList.add('js-reveal-ready');

    if (!customerRevealObserver) {
        customerRevealObserver = new IntersectionObserver((entries, observer) => {
            let batchIndex = 0;

            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                const explicitDelay = entry.target.getAttribute('data-reveal-delay');
                const delayMs = explicitDelay !== null ? Number.parseInt(explicitDelay, 10) || 0 : batchIndex * 50;
                batchIndex += 1;

                revealElement(entry.target, delayMs);
                observer.unobserve(entry.target);
            });
        }, {
            rootMargin: '0px 0px -40px 0px',
            threshold: 0.08,
        });
    }

    targets.forEach((element) => {
        if (element.classList.contains('is-revealed')) {
            return;
        }

        if (
            !element.hasAttribute('data-reveal')
            && !element.hasAttribute('data-home-reveal')
            && !element.hasAttribute('data-lazy-reveal')
        ) {
            element.setAttribute('data-lazy-reveal', '');
        }

        const rect = element.getBoundingClientRect();
        if (rect.width > 0 && rect.height > 0 && rect.top <= viewportLimit) {
            element.classList.add('is-revealed', 'is-reveal-settled');
            return;
        }

        customerRevealObserver.observe(element);
    });
}

window.duRefreshCustomerReveal = refreshCustomerReveal;
refreshCustomerReveal(document);

// Smooth FAQ accordion
const faqItems = [...document.querySelectorAll('[data-faq-item]')];

faqItems.forEach((item) => {
    const button = item.querySelector('.du-faq-question');
    if (!button) {
        return;
    }

    button.addEventListener('click', () => {
        const isOpen = item.classList.toggle('is-open');
        button.setAttribute('aria-expanded', String(isOpen));
    });
});

productCards.forEach((card) => {
    card.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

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
    if (typeof window.duRefreshCustomerReveal === 'function') {
        window.duRefreshCustomerReveal(productGrid || document);
    }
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

function applyCategoryFilterSmooth() {
    if (categorySwitchTimer !== null) {
        window.clearTimeout(categorySwitchTimer);
        categorySwitchTimer = null;
    }

    if (!productGrid || reducedMotionQuery.matches) {
        filterProducts();
        if (productGridViewport) {
            productGridViewport.scrollLeft = 0;
        }
        return;
    }

    productGrid.classList.remove('is-entering');
    productGrid.classList.add('is-switching');

    categorySwitchTimer = window.setTimeout(() => {
        categorySwitchTimer = null;
        filterProducts();

        if (productGridViewport) {
            productGridViewport.scrollLeft = 0;
        }

        productGrid.classList.remove('is-switching');
        productGrid.classList.add('is-entering');
        void productGrid.offsetHeight;

        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                productGrid.classList.remove('is-entering');
            });
        });
    }, 120);
}

function syncCategoryButtonsUI() {
    let activePill = null;

    categoryButtons.forEach((categoryButton) => {
        const isSelected = categoryButton.dataset.category === activeCategory;
        categoryButton.classList.toggle('is-selected', isSelected);
        categoryButton.setAttribute('aria-pressed', String(isSelected));

        if (isSelected && categoryButton.classList.contains('category-button')) {
            activePill = categoryButton;
        }
    });

    if (activePill) {
        positionCategoryIndicator(activePill, false);
        activePill.scrollIntoView({
            behavior: reducedMotionQuery.matches ? 'auto' : 'smooth',
            block: 'nearest',
            inline: 'nearest',
        });
    }
}

categoryButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const isFeatured = button.hasAttribute('data-featured-category');
        const isAlreadyActive = activeCategory === button.dataset.category;

        activeCategory = (isFeatured && isAlreadyActive) ? 'all' : button.dataset.category;

        syncCategoryButtonsUI();
        applyCategoryFilterSmooth();

        if (isFeatured) {
            const catalogTarget = document.getElementById('katalog');
            if (catalogTarget) {
                lockProgrammaticScroll('katalog');
                catalogTarget.scrollIntoView({
                    behavior: reducedMotionQuery.matches ? 'auto' : 'smooth',
                    block: 'start',
                });
            }
        }
    });
});
