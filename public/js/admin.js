(function () {
    'use strict';

    var DESKTOP_BREAKPOINT = 992;

    function isDesktop() {
        return window.innerWidth > DESKTOP_BREAKPOINT;
    }

    function syncMobileToggleButton() {
        var root = document.documentElement;
        var button = document.querySelector('[data-admin-mobile-sidebar-toggle]');
        if (!button) {
            return;
        }

        var isExpanded = root.classList.contains('is-mobile-sidebar-open');
        button.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        button.setAttribute('aria-label', isExpanded ? 'Tutup Menu Navigasi' : 'Tampilkan Menu Navigasi');
    }

    function applyResponsiveState(sidebar) {
        var root = document.documentElement;

        if (isDesktop()) {
            root.classList.remove('is-mobile-sidebar-open');
        } else if (sidebar) {
            sidebar.classList.remove('is-hover-expanded');
        }

        syncMobileToggleButton();
    }

    function initAdminSidebar() {
        var root = document.documentElement;
        var sidebar = document.getElementById('admin-sidebar');
        var backdrop = document.querySelector('[data-admin-sidebar-backdrop]');
        var mobileToggle = document.querySelector('[data-admin-mobile-sidebar-toggle]');

        applyResponsiveState(sidebar);

        if (sidebar) {
            sidebar.addEventListener('mouseenter', function () {
                if (isDesktop()) {
                    sidebar.classList.add('is-hover-expanded');
                }
            });

            sidebar.addEventListener('mouseleave', function () {
                sidebar.classList.remove('is-hover-expanded');
            });
        }

        if (mobileToggle) {
            mobileToggle.addEventListener('click', function () {
                if (!isDesktop()) {
                    root.classList.toggle('is-mobile-sidebar-open');
                    syncMobileToggleButton();
                }
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                root.classList.remove('is-mobile-sidebar-open');
                syncMobileToggleButton();
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && root.classList.contains('is-mobile-sidebar-open')) {
                root.classList.remove('is-mobile-sidebar-open');
                syncMobileToggleButton();
            }
        });

        window.addEventListener('resize', function () {
            applyResponsiveState(sidebar);
        });
    }

    function initAdminDatePickers() {
        document.addEventListener('click', function (event) {
            var input = event.target.closest('input[type="date"]');
            if (!input || input.disabled || input.readOnly) {
                return;
            }

            if (typeof input.showPicker === 'function') {
                try {
                    input.showPicker();
                } catch (e) {}
            }
        });
    }

    var adminLazyObserver = null;
    var ADMIN_LAZY_SELECTORS = [
        '[data-admin-lazy]',
        '.admin-order-table-panel',
        '.admin-product-table-panel',
        '.du-admin-cust-table-panel',
        '.admin-report-table-panel'
    ].join(', ');

    function isReducedMotion() {
        return Boolean(
            window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        );
    }

    function settleAdminLazyItem(element) {
        if (!element) {
            return;
        }

        var settled = false;
        var markSettled = function () {
            if (settled) {
                return;
            }
            settled = true;
            element.classList.add('is-settled');
        };

        element.addEventListener('transitionend', function (event) {
            if (event.target === element && (event.propertyName === 'transform' || event.propertyName === 'opacity')) {
                markSettled();
            }
        }, { once: true });

        window.setTimeout(markSettled, 480);
    }

    function ensureAdminLazyObserver() {
        if (adminLazyObserver || !('IntersectionObserver' in window)) {
            return adminLazyObserver;
        }

        adminLazyObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                settleAdminLazyItem(entry.target);
                observer.unobserve(entry.target);
            });
        }, {
            rootMargin: '0px 0px -40px 0px',
            threshold: 0.08
        });

        return adminLazyObserver;
    }

    function refreshAdminLazyObserver(root) {
        var scope = root instanceof Element ? root : document;
        var targets = scope.querySelectorAll(ADMIN_LAZY_SELECTORS);
        if (!targets.length) {
            return;
        }

        var viewportLimit = (window.innerHeight || document.documentElement.clientHeight || 800) * 0.96;
        var noMotion = isReducedMotion() || !('IntersectionObserver' in window);
        var observer = noMotion ? null : ensureAdminLazyObserver();

        Array.prototype.forEach.call(targets, function (el) {
            if (el.classList.contains('is-settled')) {
                return;
            }

            var rect = el.getBoundingClientRect();
            if (noMotion || (rect.width > 0 && rect.height > 0 && rect.top <= viewportLimit)) {
                el.classList.add('du-admin-lazy-item', 'is-visible', 'is-settled');
                return;
            }

            el.classList.add('du-admin-lazy-item');
            observer.observe(el);
        });
    }

    window.duRefreshLazyObserver = refreshAdminLazyObserver;

    function initAdminPageEntrance() {
        var stage = document.querySelector('[data-admin-page-stage]') || document.querySelector('.du-admin-page-stage');
        if (!stage) {
            return;
        }

        if (isReducedMotion()) {
            stage.classList.add('is-animated');
            refreshAdminLazyObserver(stage);
            return;
        }

        var viewportLimit = (window.innerHeight || document.documentElement.clientHeight || 800) * 0.94;
        var observer = ensureAdminLazyObserver();

        Array.prototype.forEach.call(stage.children, function (child, index) {
            var rect = child.getBoundingClientRect();
            var isBelowFold = index >= 2 && rect.top > viewportLimit;

            if (isBelowFold && observer) {
                child.classList.add('du-admin-lazy-item');
                observer.observe(child);
                return;
            }

            child.addEventListener('animationend', function (event) {
                if (event.target === child && event.animationName === 'duAdminPageEnter') {
                    child.classList.add('is-animated');
                }
            });
        });

        var subPanels = stage.querySelectorAll('.admin-dashboard-lower-grid > *, .du-admin-cust-card');
        Array.prototype.forEach.call(subPanels, function (panel) {
            var rect = panel.getBoundingClientRect();
            if (observer && rect.top > viewportLimit) {
                panel.classList.add('du-admin-lazy-item');
                observer.observe(panel);
            }
        });

        refreshAdminLazyObserver(stage);

        window.setTimeout(function () {
            stage.classList.add('is-animated');
        }, 560);
    }

    function initAdminCommon() {
        initAdminSidebar();
        initAdminDatePickers();
        initAdminPageEntrance();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminCommon);
    } else {
        initAdminCommon();
    }
})();
