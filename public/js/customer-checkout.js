const checkoutStorageKey = 'tokoDapurUndaCart';
const checkoutIdempotencyKeyStorageKey = 'tokoDapurUndaCheckoutKey';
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

function renderCheckoutItems(items) {
    const itemList = document.querySelector('[data-checkout-items]');
    const emptyMessage = document.querySelector('[data-checkout-empty]');
    const itemCount = document.querySelector('[data-checkout-item-count]');
    const submitButton = checkoutForm.querySelector('[data-checkout-submit]');
    const totalQuantity = items.reduce((total, item) => total + item.quantity, 0);

    itemCount.textContent = `${items.length} jenis · ${totalQuantity} pcs`;
    emptyMessage.hidden = items.length > 0;
    submitButton.disabled = items.length === 0;
    itemList.replaceChildren();

    items.forEach((item) => {
        const product = checkoutProductsBySlug.get(item.slug);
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
        const unitPrice = document.createElement('small');
        unitPrice.textContent = typeof product?.price === 'string' && product.price.trim() !== ''
            ? `Harga satuan: Rp ${product.price}`
            : 'Harga diverifikasi saat pesanan dibuat';
        copy.append(productName, quantity, unitPrice);
        listItem.append(copy);
        itemList.append(listItem);
    });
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

function getCheckoutIdempotencyKey() {
    let key = window.localStorage.getItem(checkoutIdempotencyKeyStorageKey);

    if (!key) {
        key = window.crypto.randomUUID();
        window.localStorage.setItem(checkoutIdempotencyKeyStorageKey, key);
    }

    return key;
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
    });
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
            window.localStorage.removeItem(checkoutIdempotencyKeyStorageKey);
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
    renderCheckoutItems(cart.items);

    if (cart.error) {
        showCheckoutFeedback(cart.error);
    } else if (cart.items.length === 0) {
        showCheckoutFeedback('Keranjang kosong. Tambahkan produk sebelum melanjutkan.');
    }

    checkoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();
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
                    'Idempotency-Key': getCheckoutIdempotencyKey(),
                },
                body: JSON.stringify(payload),
            });
            const contentType = response.headers.get('content-type') ?? '';
            if (!contentType.includes('application/json')) {
                throw new Error('Sesi Anda mungkin telah berakhir. Muat ulang halaman lalu masuk kembali.');
            }

            const result = await response.json();
            if (!response.ok) {
                if (response.status === 422 && result.errors) {
                    displayValidationErrors(result.errors);
                }

                throw new Error(result.message || 'Pesanan belum dapat dibuat. Periksa kembali data dan stok produk.');
            }

            if (!Number.isSafeInteger(result.order_id) || result.order_id < 1) {
                throw new Error('Server tidak mengembalikan nomor pesanan yang valid. Hubungi toko sebelum mencoba lagi.');
            }

            const statusUrl = new URL(checkoutForm.dataset.statusUrl, window.location.origin);
            statusUrl.searchParams.set('order', String(result.order_id));

            if (typeof result.invoice_url === 'string') {
                const invoiceUrl = new URL(result.invoice_url);
                if (
                    invoiceUrl.protocol !== 'https:'
                    || (invoiceUrl.hostname !== 'checkout.xendit.co' && !invoiceUrl.hostname.endsWith('.xendit.co'))
                ) {
                    throw new Error('Server mengembalikan tautan pembayaran yang tidak valid.');
                }

                window.localStorage.setItem(checkoutSuccessOrderStorageKey, String(result.order_id));
                window.location.assign(invoiceUrl.toString());

                return;
            }

            window.localStorage.setItem(checkoutSuccessOrderStorageKey, String(result.order_id));
            window.location.assign(statusUrl.toString());
        } catch (error) {
            showCheckoutFeedback(error instanceof Error ? error.message : 'Terjadi kesalahan saat membuat pesanan.');
            submitButton.disabled = false;
        }
    });
}
