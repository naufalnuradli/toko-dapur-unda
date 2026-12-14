const productCatalog = Array.isArray(window.customerProductCatalog) ? window.customerProductCatalog : [];
const productsBySlug = new Map(
    productCatalog
        .filter((product) => typeof product.slug === 'string')
        .map((product) => [product.slug, product]),
);
const cartLinks = [...document.querySelectorAll('[data-cart-link]')];
const cartBadges = [...document.querySelectorAll('[data-cart-count]')];
const cartPage = document.querySelector('[data-cart-page]');
const cartItemList = cartPage?.querySelector('[data-cart-items]');
const cartContent = cartPage?.querySelector('[data-cart-content]');
const cartEmptyState = cartPage?.querySelector('[data-cart-empty]');
const cartStatus = cartPage?.querySelector('[data-cart-status]');
const checkoutButton = cartPage?.querySelector('[data-cart-checkout]');
const cartToast = document.querySelector('[data-cart-toast]');
let toastDismissTimer;
let toastHideTimer;

function normalizeItems(items) {
    const normalizedItems = [];

    items.forEach((item) => {
        if (!item || typeof item !== 'object' || typeof item.slug !== 'string') {
            return;
        }

        const product = productsBySlug.get(item.slug);
        if (!product || !Number.isSafeInteger(item.quantity) || item.quantity < 1 || product.stock_quantity < 1) {
            return;
        }

        const existingItem = normalizedItems.find((cartItem) => cartItem.slug === item.slug);
        if (existingItem) {
            existingItem.quantity = Math.min(product.stock_quantity, existingItem.quantity + item.quantity);
            return;
        }

        normalizedItems.push({
            slug: item.slug,
            quantity: Math.min(product.stock_quantity, item.quantity),
        });
    });

    return normalizedItems;
}

let serverCartItems = normalizeItems(Array.isArray(window.customerInitialCart) ? window.customerInitialCart : []);

function readCart() {
    return { items: serverCartItems, available: true, recovered: false };
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

function getProductPrice(product) {
    return Number.parseInt(product.price.replace(/\D/g, ''), 10);
}

function updateCartBadge(items) {
    const productTypeCount = items.length;

    cartBadges.forEach((badge) => {
        badge.textContent = String(productTypeCount);
        badge.hidden = productTypeCount === 0;
    });

    cartLinks.forEach((link) => {
        link.setAttribute('aria-label', `Keranjang, ${productTypeCount} jenis produk`);
    });
}

function triggerCartBadgePop() {
    cartBadges.forEach((badge) => {
        if (badge.hidden) {
            return;
        }

        badge.classList.remove('du-cart-pop');
        void badge.offsetWidth;
        badge.classList.add('du-cart-pop');
    });
}

function notifyCartChanged(items) {
    updateCartBadge(items);
    window.dispatchEvent(new Event('customer-cart:updated'));
}

function setItems(items) {
    serverCartItems = normalizeItems(Array.isArray(items) ? items : []);
    notifyCartChanged(serverCartItems);

    return true;
}

function getCsrfToken() {
    return window.customerAuthState?.csrfToken
        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || '';
}

async function requestUpdateQuantity(slug, requestedQuantity) {
    const product = productsBySlug.get(slug);
    if (!product || !Number.isSafeInteger(requestedQuantity)) {
        return { success: false, message: 'Jumlah produk tidak valid.' };
    }

    if (requestedQuantity < 1) {
        return { success: false, message: 'Jumlah minimal 1. Gunakan tombol Hapus untuk mengeluarkan produk.' };
    }

    try {
        const response = await fetch(window.customerAuthState?.cartUpdateUrl || '/keranjang/item', {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ slug, quantity: requestedQuantity }),
        });

        if (response.status === 401) {
            openGuestLoginModal();

            return { success: false, guestBlocked: true, message: '' };
        }

        const payload = await response.json().catch(() => ({}));
        if (Array.isArray(payload.items)) {
            setItems(payload.items);
        }

        if (!response.ok) {
            return {
                success: false,
                message: payload.message || 'Perubahan jumlah tidak dapat disimpan.',
            };
        }

        return {
            success: true,
            capped: Boolean(payload.capped),
            message: payload.message || `Jumlah ${product.name} diperbarui.`,
        };
    } catch {
        return { success: false, message: 'Gagal memperbarui jumlah produk. Silakan coba lagi.' };
    }
}

async function requestRemoveItem(slug) {
    try {
        const response = await fetch(window.customerAuthState?.cartRemoveUrl || '/keranjang/item', {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ slug }),
        });

        if (response.status === 401) {
            openGuestLoginModal();

            return { success: false, guestBlocked: true, message: '' };
        }

        const payload = await response.json().catch(() => ({}));
        if (Array.isArray(payload.items)) {
            setItems(payload.items);
        }

        if (!response.ok) {
            return {
                success: false,
                message: payload.message || 'Produk tidak dapat dihapus dari keranjang.',
            };
        }

        return {
            success: true,
            message: payload.message || 'Produk dihapus dari keranjang.',
        };
    } catch {
        return { success: false, message: 'Gagal menghapus produk dari keranjang. Silakan coba lagi.' };
    }
}

async function commitCartQuantity(input) {
    const item = input.closest('[data-cart-item]');
    const product = productsBySlug.get(item?.dataset.cartItem);
    if (!item?.isConnected || !product) {
        return;
    }

    const parsedQuantity = input.value.trim() === '' ? 1 : Number(input.value);
    const requestedQuantity = Number.isSafeInteger(parsedQuantity) ? parsedQuantity : 1;
    const quantity = Math.min(product.stock_quantity, Math.max(1, requestedQuantity));
    const quantityWasCapped = requestedQuantity > product.stock_quantity;
    const result = await requestUpdateQuantity(item.dataset.cartItem, quantity);

    if (!result.success) {
        const currentItem = readCart().items.find((cartItem) => cartItem.slug === item.dataset.cartItem);
        input.value = String(currentItem?.quantity ?? 1);
        showCartStatus(result.message);

        return;
    }

    showCartStatus(quantityWasCapped || result.capped ? result.message : '');
}

function showCartStatus(message) {
    if (!cartStatus) {
        return;
    }

    cartStatus.textContent = message;
    cartStatus.hidden = message.length === 0;
}

function showToast(message, type = 'success') {
    if (!cartToast) {
        return;
    }

    window.clearTimeout(toastDismissTimer);
    window.clearTimeout(toastHideTimer);
    cartToast.textContent = message;
    cartToast.dataset.toastType = type;
    cartToast.hidden = false;
    window.requestAnimationFrame(() => cartToast.classList.add('is-visible'));

    toastDismissTimer = window.setTimeout(() => {
        cartToast.classList.remove('is-visible');
        toastHideTimer = window.setTimeout(() => {
            cartToast.hidden = true;
        }, 220);
    }, 3200);
}

function createCartButton(label, action, className) {
    const button = document.createElement('button');
    button.className = className;
    button.type = 'button';
    button.dataset.cartAction = action;
    button.setAttribute('aria-label', label);

    return button;
}

function createCartItem(item) {
    const product = productsBySlug.get(item.slug);
    const unitPrice = getProductPrice(product);
    const article = document.createElement('article');
    article.className = 'cart-item';
    article.dataset.cartItem = item.slug;

    const image = document.createElement('img');
    image.className = 'cart-item-image';
    image.src = product.image;
    image.alt = product.name;
    image.loading = 'lazy';
    image.decoding = 'async';

    const details = document.createElement('div');
    details.className = 'cart-item-details';

    const category = document.createElement('p');
    category.className = 'cart-item-category';
    category.textContent = product.category;

    const name = document.createElement('h2');
    name.className = 'cart-item-name';
    name.textContent = product.name;

    const price = document.createElement('p');
    price.className = 'cart-item-unit-price';
    price.textContent = `${formatCurrency(unitPrice)} / pcs`;

    const subtotal = document.createElement('p');
    subtotal.className = 'cart-item-subtotal';
    const subtotalLabel = document.createElement('span');
    subtotalLabel.textContent = 'Subtotal';
    const subtotalAmount = document.createElement('strong');
    subtotalAmount.textContent = formatCurrency(unitPrice * item.quantity);
    subtotal.append(subtotalLabel, subtotalAmount);

    details.append(category, name, price, subtotal);

    const actions = document.createElement('div');
    actions.className = 'cart-item-actions';

    const quantityControls = document.createElement('div');
    quantityControls.className = 'cart-quantity-control';
    quantityControls.setAttribute('aria-label', `Jumlah ${product.name}`);

    const decreaseButton = createCartButton(`Kurangi jumlah ${product.name}`, 'decrease', 'cart-quantity-button');
    decreaseButton.textContent = '−';

    const quantity = document.createElement('input');
    quantity.className = 'cart-quantity-value';
    quantity.type = 'text';
    quantity.inputMode = 'numeric';
    quantity.pattern = '[0-9]*';
    quantity.autocomplete = 'off';
    quantity.setAttribute('role', 'spinbutton');
    quantity.setAttribute('aria-label', `Jumlah ${product.name}`);
    quantity.setAttribute('aria-valuemin', '1');
    quantity.setAttribute('aria-valuemax', String(product.stock_quantity));
    quantity.setAttribute('aria-valuenow', String(item.quantity));
    quantity.dataset.cartQuantity = '';
    quantity.value = String(item.quantity);

    const increaseButton = createCartButton(`Tambah jumlah ${product.name}`, 'increase', 'cart-quantity-button');
    increaseButton.textContent = '+';

    quantityControls.append(decreaseButton, quantity, increaseButton);

    const removeButton = createCartButton(`Hapus ${product.name} dari keranjang`, 'remove', 'cart-remove-button');
    removeButton.textContent = 'Hapus';

    actions.append(quantityControls, removeButton);
    article.append(image, details, actions);

    return article;
}

function renderCart(cart = readCart()) {
    if (!cartPage || !cartItemList || !cartContent || !cartEmptyState) {
        return;
    }

    updateCartBadge(cart.items);

    if (!cart.available) {
        showCartStatus('Penyimpanan keranjang tidak tersedia. Periksa pengaturan penyimpanan browser Anda.');
    } else if (cart.recovered) {
        showCartStatus('Data keranjang yang tidak valid telah dibersihkan. Silakan periksa kembali item Anda.');
    }

    const fragment = document.createDocumentFragment();
    cart.items.forEach((item) => fragment.append(createCartItem(item)));
    cartItemList.replaceChildren(fragment);

    const isEmpty = cart.items.length === 0;
    cartEmptyState.hidden = !isEmpty;
    cartContent.hidden = isEmpty;

    const totalQuantity = cart.items.reduce((total, item) => total + item.quantity, 0);
    const totalAmount = cart.items.reduce((total, item) => {
        const product = productsBySlug.get(item.slug);

        return total + (getProductPrice(product) * item.quantity);
    }, 0);

    cartPage.querySelector('[data-cart-type-count]').textContent = String(cart.items.length);
    cartPage.querySelector('[data-cart-total-quantity]').textContent = String(totalQuantity);
    cartPage.querySelector('[data-cart-total-amount]').textContent = formatCurrency(totalAmount);
}

function openGuestLoginModal() {
    const modal = document.querySelector('[data-guest-login-modal]');
    if (!modal) {
        return;
    }

    modal.hidden = false;
    const primaryLink = modal.querySelector('.du-guest-modal-btn-primary');
    if (primaryLink instanceof HTMLElement) {
        primaryLink.focus();
    }
}

function closeGuestLoginModal() {
    const modal = document.querySelector('[data-guest-login-modal]');
    if (!modal) {
        return;
    }

    modal.hidden = true;
}

function openActiveOrderModal({ orderCode = '', orderUrl = '' } = {}) {
    const modal = document.getElementById('duActiveOrderModal');
    if (!modal) {
        return;
    }

    const codeBadge = document.getElementById('duActiveOrderCode');
    const orderLink = document.getElementById('duActiveOrderLink');
    const fallbackUrl = window.customerAuthState?.ordersUrl || '/pesanan';

    if (codeBadge) {
        codeBadge.textContent = typeof orderCode === 'string' ? orderCode.trim() : '';
    }

    if (orderLink instanceof HTMLAnchorElement) {
        orderLink.href = typeof orderUrl === 'string' && orderUrl.trim() !== '' ? orderUrl : fallbackUrl;
    }

    modal.hidden = false;
    if (orderLink instanceof HTMLElement) {
        orderLink.focus();
    }
}

function closeActiveOrderModal() {
    const modal = document.getElementById('duActiveOrderModal');
    if (!modal) {
        return;
    }

    modal.hidden = true;
}

let logoutModalTrigger = null;

function openLogoutConfirmModal(trigger = null) {
    const modal = document.getElementById('duLogoutConfirmModal');
    if (!modal) {
        return;
    }

    const openMobileMenu = document.querySelector('.mobile-profile-menu[open]');
    if (openMobileMenu) {
        openMobileMenu.removeAttribute('open');
    }

    logoutModalTrigger = trigger instanceof HTMLElement ? trigger : null;
    modal.hidden = false;

    const cancelButton = modal.querySelector('[data-logout-modal-close]');
    if (cancelButton instanceof HTMLElement) {
        cancelButton.focus();
    }
}

function closeLogoutConfirmModal() {
    const modal = document.getElementById('duLogoutConfirmModal');
    if (!modal) {
        return;
    }

    modal.hidden = true;
    if (logoutModalTrigger && logoutModalTrigger.isConnected) {
        logoutModalTrigger.focus();
    }
    logoutModalTrigger = null;
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const logoutOpenTrigger = event.target.closest('[data-logout-modal-open]');
    if (logoutOpenTrigger) {
        openLogoutConfirmModal(logoutOpenTrigger);
        return;
    }

    if (event.target.closest('[data-logout-modal-close]')) {
        closeLogoutConfirmModal();
        return;
    }

    if (event.target.closest('[data-guest-modal-close]')) {
        closeGuestLoginModal();
        return;
    }

    if (event.target.closest('[data-active-order-modal-close]')) {
        closeActiveOrderModal();
        return;
    }

    const guestModal = document.querySelector('[data-guest-login-modal]');
    if (guestModal && !guestModal.hidden && event.target === guestModal) {
        closeGuestLoginModal();
        return;
    }

    const activeOrderModal = document.getElementById('duActiveOrderModal');
    if (activeOrderModal && !activeOrderModal.hidden && event.target === activeOrderModal) {
        closeActiveOrderModal();
        return;
    }

    const logoutModal = document.getElementById('duLogoutConfirmModal');
    if (logoutModal && !logoutModal.hidden && event.target === logoutModal) {
        closeLogoutConfirmModal();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const guestModal = document.querySelector('[data-guest-login-modal]');
    if (guestModal && !guestModal.hidden) {
        closeGuestLoginModal();
    }

    const activeOrderModal = document.getElementById('duActiveOrderModal');
    if (activeOrderModal && !activeOrderModal.hidden) {
        closeActiveOrderModal();
    }

    const logoutModal = document.getElementById('duLogoutConfirmModal');
    if (logoutModal && !logoutModal.hidden) {
        closeLogoutConfirmModal();
    }
});

async function requestAddItem(slug, requestedQuantity) {
    const authState = window.customerAuthState;
    if (!authState?.isAuthenticated) {
        openGuestLoginModal();

        return { success: false, guestBlocked: true, message: '' };
    }

    try {
        const response = await fetch(authState.cartAddUrl || '/keranjang/tambah', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ slug, quantity: requestedQuantity }),
        });

        if (response.status === 401) {
            openGuestLoginModal();

            return { success: false, guestBlocked: true, message: '' };
        }

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 422 && payload?.code === 'ACTIVE_ORDER_EXISTS') {
                openActiveOrderModal({
                    orderCode: payload.order_code || payload.active_order_code || '',
                    orderUrl: payload.order_url || payload.active_order_url || authState.ordersUrl || '/pesanan',
                });

                return { success: false, guestBlocked: false, activeOrderBlocked: true, message: '' };
            }

            if (Array.isArray(payload?.items)) {
                setItems(payload.items);
            }

            return {
                success: false,
                guestBlocked: false,
                activeOrderBlocked: false,
                message: (typeof payload?.message === 'string' && payload.message.trim() !== '')
                    ? payload.message
                    : 'Tidak dapat menambahkan produk ke keranjang.',
            };
        }

        if (Array.isArray(payload?.items)) {
            setItems(payload.items);
        }

        triggerCartBadgePop();

        return {
            success: true,
            message: payload.message || 'Produk berhasil ditambahkan ke keranjang.',
        };
    } catch {
        return { success: false, guestBlocked: false, message: 'Gagal memeriksa status keranjang. Silakan coba lagi.' };
    }
}

const initialCart = readCart();
updateCartBadge(initialCart.items);

document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const addButton = event.target.closest('[data-cart-add]');
    if (!addButton) {
        return;
    }

    event.stopPropagation();
    const result = await requestAddItem(addButton.dataset.productSlug, Number(addButton.dataset.productQuantity));
    if (result.guestBlocked || result.activeOrderBlocked) {
        return;
    }

    showToast(result.message, result.success ? 'success' : 'error');
});

cartItemList?.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const button = event.target.closest('[data-cart-action]');
    const item = button?.closest('[data-cart-item]');
    if (!button || !item) {
        return;
    }

    const slug = item.dataset.cartItem;

    if (button.dataset.cartAction === 'remove') {
        const removeResult = await requestRemoveItem(slug);
        if (!removeResult.success) {
            showCartStatus(removeResult.message);
        } else {
            showCartStatus('');
        }

        return;
    }

    const input = item.querySelector('[data-cart-quantity]');
    const currentQuantity = Number(input.value) || 1;
    const nextQuantity = button.dataset.cartAction === 'increase'
        ? currentQuantity + 1
        : currentQuantity - 1;

    if (button.dataset.cartAction === 'decrease' && nextQuantity < 1) {
        return;
    }

    const result = await requestUpdateQuantity(slug, nextQuantity);
    const product = productsBySlug.get(slug);
    const quantityWasCapped = button.dataset.cartAction === 'increase'
        && product
        && nextQuantity > product.stock_quantity;

    if (!result.success || quantityWasCapped || result.capped) {
        showCartStatus(result.message);
    } else {
        showCartStatus('');
    }
});

cartItemList?.addEventListener('focusin', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-cart-quantity]')) {
        event.target.select();
    }
});

cartItemList?.addEventListener('input', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-cart-quantity]')) {
        return;
    }

    const quantity = Number(event.target.value);
    if (Number.isSafeInteger(quantity)) {
        event.target.setAttribute('aria-valuenow', String(quantity));
    } else {
        event.target.removeAttribute('aria-valuenow');
    }
});

cartItemList?.addEventListener('pointerdown', (event) => {
    if (event.target instanceof Element && event.target.closest('.cart-quantity-button')) {
        event.preventDefault();
    }
});

cartItemList?.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-cart-quantity]')) {
        return;
    }

    const input = event.target;
    window.setTimeout(() => {
        const item = input.closest('[data-cart-item]');
        if (!item?.isConnected) {
            return;
        }

        const focusedAction = document.activeElement instanceof Element
            ? document.activeElement.closest('[data-cart-action]')
            : null;
        if (focusedAction && item.contains(focusedAction)) {
            return;
        }

        commitCartQuantity(input);
    }, 0);
});

cartItemList?.addEventListener('focusout', (event) => {
    if (!(event.target instanceof HTMLButtonElement) || !event.target.matches('.cart-quantity-button')) {
        return;
    }

    const item = event.target.closest('[data-cart-item]');
    const nextTarget = event.relatedTarget;
    if (!item || (nextTarget instanceof Element && item.contains(nextTarget)
        && (nextTarget.matches('[data-cart-quantity]') || nextTarget.matches('.cart-quantity-button')))) {
        return;
    }

    const input = item.querySelector('[data-cart-quantity]');
    if (input) {
        commitCartQuantity(input);
    }
});

cartItemList?.addEventListener('keydown', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-cart-quantity]')) {
        return;
    }

    const input = event.target;
    const item = input.closest('[data-cart-item]');
    const product = productsBySlug.get(item?.dataset.cartItem);
    if (!item || !product) {
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        input.blur();

        return;
    }

    if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
        return;
    }

    event.preventDefault();
    const currentQuantity = Number(input.value) || 1;
    const adjustment = event.key === 'ArrowUp' ? 1 : -1;
    input.value = String(Math.min(product.stock_quantity, Math.max(1, currentQuantity + adjustment)));
    input.setAttribute('aria-valuenow', input.value);
});

checkoutButton?.addEventListener('click', () => {
    const checkoutUrl = checkoutButton.dataset.checkoutUrl;
    if (!checkoutUrl) {
        showCartStatus('Halaman checkout belum tersedia. Silakan coba kembali nanti.');

        return;
    }

    window.location.assign(checkoutUrl);
});

window.addEventListener('customer-cart:updated', () => renderCart());

if (cartPage) {
    renderCart(initialCart);
}

if (window.duActiveOrderModalFlash && typeof window.duActiveOrderModalFlash === 'object') {
    openActiveOrderModal({
        orderCode: window.duActiveOrderModalFlash.order_code || '',
        orderUrl: window.duActiveOrderModalFlash.order_url || '',
    });
}

window.CustomerCart = {
    readCart,
    setItems,
    requestAddItem,
    updateQuantity: requestUpdateQuantity,
    removeItem: requestRemoveItem,
    showToast,
    openGuestLoginModal,
    closeGuestLoginModal,
    openActiveOrderModal,
    closeActiveOrderModal,
};
