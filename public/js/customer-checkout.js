const checkoutStorageKey = 'tokoDapurUndaCart';
const checkoutSuccessOrderStorageKey = 'tokoDapurUndaSuccessfulOrder';
const checkoutForm = document.querySelector('[data-checkout-form]');
const orderSuccess = document.querySelector('[data-order-success]');
const checkoutCatalog = Array.isArray(window.customerProductCatalog) ? window.customerProductCatalog : [];
const checkoutProductsBySlug = new Map(
    checkoutCatalog
        .filter((product) => typeof product.slug === 'string')
        .map((product) => [product.slug, product]),
);

function showCheckoutFeedback(message, isError = true) {
    document.querySelectorAll('[data-checkout-feedback]').forEach((feedback) => {
        feedback.textContent = message;
        feedback.dataset.feedbackType = isError ? 'error' : 'success';
        feedback.hidden = message.length === 0;
    });
}

function readCheckoutItems() {
    let storedCart;

    try {
        storedCart = window.localStorage.getItem(checkoutStorageKey);
    } catch {
        return { items: [], error: 'Keranjang tidak dapat dibaca dari penyimpanan browser.' };
    }

    if (storedCart === null) {
        return { items: [], error: '' };
    }

    let parsedCart;
    try {
        parsedCart = JSON.parse(storedCart);
    } catch {
        return { items: [], error: 'Data keranjang tidak valid. Kembali ke keranjang dan periksa produk Anda.' };
    }

    if (!Array.isArray(parsedCart)) {
        return { items: [], error: 'Format keranjang tidak valid. Kembali ke keranjang dan periksa produk Anda.' };
    }

    const items = [];
    const quantitiesBySlug = new Map();
    for (const item of parsedCart) {
        if (
            !item
            || typeof item !== 'object'
            || typeof item.slug !== 'string'
            || !Number.isSafeInteger(item.quantity)
            || item.quantity < 1
        ) {
            return { items: [], error: 'Ada data keranjang yang tidak valid. Kembali ke keranjang untuk memperbaikinya.' };
        }

        const quantity = (quantitiesBySlug.get(item.slug) ?? 0) + item.quantity;
        if (!Number.isSafeInteger(quantity)) {
            return { items: [], error: 'Jumlah produk melebihi batas yang dapat diproses.' };
        }

        quantitiesBySlug.set(item.slug, quantity);
    }

    quantitiesBySlug.forEach((quantity, slug) => {
        items.push({ slug, quantity });
    });

    return { items, error: '' };
}

function getProductUnitPrice(product) {
    if (!product) {
        return 0;
    }
    if (typeof product.price_amount === 'number' && Number.isFinite(product.price_amount)) {
        return product.price_amount;
    }
    if (typeof product.price === 'number' && Number.isFinite(product.price)) {
        return product.price;
    }
    if (typeof product.price === 'string') {
        const numeric = Number.parseInt(product.price.replace(/\D/g, ''), 10);
        return Number.isFinite(numeric) ? numeric : 0;
    }
    return 0;
}

function formatCurrency(amount) {
    return `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`;
}

function getSelectedPaymentMethodName() {
    const selectedInput = document.querySelector('[data-payment-option] input[type="radio"]:checked');
    if (!selectedInput) {
        return 'QRIS (Online)';
    }
    switch (selectedInput.value) {
        case 'bri_va':
            return 'BRI Virtual Account (Online)';
        case 'cash':
            return 'Tunai di Kasir (Offline)';
        case 'qris':
        default:
            return 'QRIS (Online)';
    }
}

function updateCheckoutSummary() {
    if (!checkoutForm) {
        return;
    }

    const cart = readCheckoutItems();
    const items = cart.items;
    const itemList = document.querySelector('[data-checkout-items]');
    const emptyMessage = document.querySelector('[data-checkout-empty]');
    const itemCount = document.querySelector('[data-checkout-item-count]');
    const subtotalDisplay = document.querySelector('[data-checkout-subtotal]');
    const totalDisplay = document.querySelector('[data-checkout-total]');
    const methodDisplay = document.querySelector('[data-checkout-selected-method]');
    const breakdownContainer = document.querySelector('[data-checkout-breakdown]');
    const submitButton = checkoutForm.querySelector('[data-checkout-submit]');

    if (cart.error) {
        showCheckoutFeedback(cart.error);
    } else if (items.length === 0) {
        showCheckoutFeedback('Keranjang kosong. Tambahkan produk sebelum melanjutkan.');
    } else {
        showCheckoutFeedback('');
    }

    const totalQuantity = items.reduce((total, item) => total + item.quantity, 0);

    if (itemCount) {
        itemCount.textContent = items.length > 0
            ? `${items.length} jenis · ${totalQuantity} pcs`
            : '0 item';
    }

    if (emptyMessage) {
        emptyMessage.hidden = items.length > 0;
    }

    if (breakdownContainer) {
        breakdownContainer.hidden = items.length === 0;
    }

    const hasActiveOrder = checkoutForm.dataset.hasActiveOrder === 'true';

    if (submitButton) {
        submitButton.disabled = hasActiveOrder || items.length === 0 || Boolean(cart.error);
    }

    if (methodDisplay) {
        methodDisplay.textContent = getSelectedPaymentMethodName();
    }

    if (!itemList) {
        return;
    }

    itemList.replaceChildren();

    let totalAmount = 0;

    items.forEach((item) => {
        const product = checkoutProductsBySlug.get(item.slug);
        const unitPrice = getProductUnitPrice(product);
        const itemSubtotal = unitPrice * item.quantity;
        totalAmount += itemSubtotal;

        const listItem = document.createElement('li');
        listItem.className = 'checkout-summary-item';

        if (typeof product?.image === 'string' && product.image.trim() !== '') {
            const image = document.createElement('img');
            image.src = product.image;
            image.alt = '';
            image.loading = 'lazy';
            listItem.append(image);
        }

        const copy = document.createElement('span');
        const productName = document.createElement('span');
        productName.textContent = typeof product?.name === 'string' && product.name.trim() !== ''
            ? product.name
            : 'Produk tidak tersedia';

        const quantity = document.createElement('small');
        quantity.textContent = `Jumlah: ${item.quantity} pcs`;

        const priceText = document.createElement('small');
        priceText.textContent = unitPrice > 0
            ? `Harga satuan: ${formatCurrency(unitPrice)}`
            : (typeof product?.price === 'string' && product.price.trim() !== ''
                ? `Harga satuan: Rp ${product.price}`
                : 'Harga diverifikasi saat pesanan dibuat');

        const subtotalText = document.createElement('small');
        subtotalText.className = 'checkout-summary-item-subtotal';
        subtotalText.textContent = unitPrice > 0
            ? `Subtotal: ${formatCurrency(itemSubtotal)}`
            : 'Subtotal: -';

        copy.append(productName, quantity, priceText, subtotalText);
        listItem.append(copy);
        itemList.append(listItem);
    });

    if (subtotalDisplay) {
        subtotalDisplay.textContent = formatCurrency(totalAmount);
    }

    if (totalDisplay) {
        totalDisplay.textContent = formatCurrency(totalAmount);
    }
}

function renderCheckoutItems(items) {
    updateCheckoutSummary();
}

function displayValidationErrors(errors) {
    document.querySelectorAll('[data-field-error]').forEach((element) => {
        element.textContent = '';
        element.hidden = true;
    });

    Object.entries(errors).forEach(([field, messages]) => {
        const element = document.querySelector(`[data-field-error="${CSS.escape(field)}"]`);
        if (element && Array.isArray(messages)) {
            element.textContent = messages[0] ?? '';
            element.hidden = element.textContent.length === 0;
        }
    });
}

function openSnapPayment() {
    const payment = document.querySelector('[data-snap-payment]');
    const button = payment?.querySelector('[data-snap-pay]');

    if (!payment || !button) {
        return;
    }

    button.addEventListener('click', () => {
        if (!window.snap || typeof window.snap.pay !== 'function') {
            showCheckoutFeedback('Jendela pembayaran belum siap. Muat ulang halaman dan coba kembali.');

            return;
        }

        window.snap.pay(payment.dataset.snapToken, {
            onSuccess: () => {
                showCheckoutFeedback('Pembayaran diterima. Status pesanan akan diperbarui setelah konfirmasi Midtrans.', false);
                window.setTimeout(() => window.location.reload(), 1500);
            },
            onPending: () => {
                showCheckoutFeedback('Pembayaran menunggu penyelesaian. Status akan diperbarui otomatis.', false);
                window.setTimeout(() => window.location.reload(), 1500);
            },
            onError: () => {
                showCheckoutFeedback('Pembayaran belum berhasil. Anda dapat mencoba kembali selama batas pembayaran belum berakhir.');
            },
            onClose: () => {
                showCheckoutFeedback('Jendela pembayaran ditutup. Pesanan tetap menunggu pembayaran.');
            },
        });
    });
}

document.querySelectorAll('[data-payment-option] input').forEach((input) => {
    input.addEventListener('change', () => {
        document.querySelectorAll('[data-payment-option]').forEach((option) => {
            option.classList.toggle('is-selected', option.querySelector('input').checked);
        });
        updateCheckoutSummary();
    });
});

window.addEventListener('storage', (event) => {
    if (event.key === checkoutStorageKey || event.key === null) {
        updateCheckoutSummary();
    }
});

window.addEventListener('customer-cart:updated', () => {
    updateCheckoutSummary();
});

if (orderSuccess) {
    let isNewlyCreatedOrder = false;

    try {
        isNewlyCreatedOrder = window.localStorage.getItem(checkoutSuccessOrderStorageKey) === orderSuccess.dataset.orderId;
    } catch {
        isNewlyCreatedOrder = false;
    }

    if (isNewlyCreatedOrder) {
        try {
            window.localStorage.removeItem(checkoutStorageKey);
            window.localStorage.removeItem(checkoutSuccessOrderStorageKey);
            window.dispatchEvent(new Event('customer-cart:updated'));
            showCheckoutFeedback('Keranjang telah dikosongkan setelah pesanan berhasil dibuat.', false);
        } catch {
            showCheckoutFeedback('Pesanan berhasil dibuat, tetapi keranjang browser tidak dapat dikosongkan. Silakan hapus item keranjang secara manual.', true);
        }
    }

    openSnapPayment();
}

if (checkoutForm) {
    const cart = readCheckoutItems();
    let isSubmitting = false;

    renderCheckoutItems(cart.items);

    if (cart.error) {
        showCheckoutFeedback(cart.error);
    } else if (cart.items.length === 0) {
        showCheckoutFeedback('Keranjang kosong. Tambahkan produk sebelum melanjutkan.');
    }

    checkoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (checkoutForm.dataset.hasActiveOrder === 'true') {
            showCheckoutFeedback('Anda masih memiliki pesanan aktif yang sedang berjalan. Selesaikan pesanan tersebut terlebih dahulu sebelum membuat pesanan baru.');

            return;
        }

        if (isSubmitting) {
            return;
        }

        displayValidationErrors({});

        const currentCart = readCheckoutItems();
        if (currentCart.error || currentCart.items.length === 0) {
            showCheckoutFeedback(currentCart.error || 'Keranjang kosong. Tambahkan produk sebelum melanjutkan.');

            return;
        }

        const submitButton = checkoutForm.querySelector('[data-checkout-submit]');
        const formData = new FormData(checkoutForm);
        const payload = {
            name: formData.get('name'),
            whatsapp: formData.get('whatsapp'),
            payment_method: formData.get('payment_method'),
            items: currentCart.items,
        };

        isSubmitting = true;
        submitButton.disabled = true;
        showCheckoutFeedback('Pesanan sedang diproses…', false);

        try {
            const response = await fetch(checkoutForm.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': formData.get('_token'),
                    'Idempotency-Key': window.crypto.randomUUID(),
                },
                body: JSON.stringify(payload),
            });
            const contentType = response.headers.get('content-type') ?? '';
            if (!contentType.includes('application/json')) {
                throw new Error('Sesi Anda mungkin telah berakhir. Muat ulang halaman lalu masuk kembali.');
            }

            const result = await response.json();
            if (!response.ok) {
                if (response.status === 422 && result?.code === 'ACTIVE_ORDER_EXISTS') {
                    window.CustomerCart?.openActiveOrderModal({
                        orderCode: result.order_code || result.active_order_code || '',
                        orderUrl: result.order_url || result.active_order_url || checkoutForm.dataset.ordersUrl || '/pesanan',
                    });
                    showCheckoutFeedback('');
                    isSubmitting = false;
                    submitButton.disabled = false;

                    return;
                }

                if (response.status === 422 && result.errors) {
                    displayValidationErrors(result.errors);
                }

                throw new Error(result.message || 'Pesanan belum dapat dibuat. Periksa kembali data dan stok produk.');
            }

            if (!Number.isSafeInteger(result.order_id) || result.order_id < 1) {
                throw new Error('Server tidak mengembalikan nomor pesanan yang valid. Hubungi toko sebelum mencoba lagi.');
            }

            // Clear cart before navigating away to prevent stale state on back/reload
            try {
                window.localStorage.removeItem(checkoutStorageKey);
                window.dispatchEvent(new Event('customer-cart:updated'));
            } catch { /* storage unavailable – proceed anyway */ }

            if (typeof result.redirect_url === 'string' && result.redirect_url.trim() !== '') {
                const redirectUrl = new URL(result.redirect_url, window.location.origin);
                if (redirectUrl.origin !== window.location.origin) {
                    throw new Error('Server mengembalikan tautan pembayaran yang tidak valid.');
                }

                window.localStorage.setItem(checkoutSuccessOrderStorageKey, String(result.order_id));
                window.location.assign(redirectUrl.toString());

                return;
            }

            // Redirect to Active Orders page with highlight
            const ordersUrl = new URL(
                checkoutForm.dataset.ordersUrl || checkoutForm.dataset.statusUrl,
                window.location.origin,
            );
            ordersUrl.searchParams.set('new_order', String(result.order_id));

            window.localStorage.setItem(checkoutSuccessOrderStorageKey, String(result.order_id));
            window.location.assign(ordersUrl.toString());
        } catch (error) {
            showCheckoutFeedback(error instanceof Error ? error.message : 'Terjadi kesalahan saat membuat pesanan.');
            isSubmitting = false;
            submitButton.disabled = false;
        }
    });
}
