const purchasePanel = document.querySelector('[data-product-purchase]');

if (purchasePanel) {
    const quantityInput = purchasePanel.querySelector('[data-product-quantity]');
    const addToCartButton = purchasePanel.querySelector('[data-add-to-cart]');
    const decreaseButton = purchasePanel.querySelector('[data-quantity-decrease]');
    const increaseButton = purchasePanel.querySelector('[data-quantity-increase]');
    const maximumQuantity = Number(purchasePanel.dataset.stockQuantity);
    let quantityWasCapped = false;

    function normalizeQuantity() {
        const quantity = quantityInput.value === '' ? 1 : Number(quantityInput.value);
        const normalizedQuantity = Number.isSafeInteger(quantity) ? quantity : 1;
        const capped = normalizedQuantity > maximumQuantity;

        quantityInput.value = String(Math.min(maximumQuantity, Math.max(1, normalizedQuantity)));
        quantityInput.setAttribute('aria-valuenow', quantityInput.value);
        quantityWasCapped = quantityWasCapped || capped;

        return capped;
    }

    function validateQuantity() {
        if (maximumQuantity > 0 && normalizeQuantity()) {
            window.CustomerCart.showToast(
                `Jumlah dibatasi sesuai stok yang tersedia (${maximumQuantity} pcs).`,
                'error',
            );
        }
    }

    function adjustQuantity(adjustment) {
        if (maximumQuantity < 1) {
            return;
        }

        const currentQuantity = Number(quantityInput.value) || 1;
        quantityInput.value = String(Math.min(maximumQuantity, Math.max(1, currentQuantity + adjustment)));
        quantityInput.setAttribute('aria-valuenow', quantityInput.value);
        quantityWasCapped = false;
    }

    quantityInput.addEventListener('focus', () => {
        quantityInput.select();
    });
    quantityInput.addEventListener('input', () => {
        quantityWasCapped = false;
        const quantity = Number(quantityInput.value);
        if (Number.isSafeInteger(quantity)) {
            quantityInput.setAttribute('aria-valuenow', String(quantity));
        } else {
            quantityInput.removeAttribute('aria-valuenow');
        }
    });
    quantityInput.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
            return;
        }

        event.preventDefault();
        adjustQuantity(event.key === 'ArrowUp' ? 1 : -1);
    });
    quantityInput.addEventListener('change', validateQuantity);
    quantityInput.addEventListener('blur', validateQuantity);
    decreaseButton.addEventListener('click', () => adjustQuantity(-1));
    increaseButton.addEventListener('click', () => adjustQuantity(1));

    addToCartButton.addEventListener('click', async () => {
        if (maximumQuantity < 1) {
            return;
        }

        normalizeQuantity();
        const quantityWasCappedBeforeAdding = quantityWasCapped;
        quantityWasCapped = false;

        const result = await window.CustomerCart.requestAddItem(
            purchasePanel.dataset.productSlug,
            Number(quantityInput.value),
        );

        if (result.guestBlocked || result.activeOrderBlocked) {
            return;
        }

        const message = quantityWasCappedBeforeAdding && result.success
            ? `${result.message} Jumlah disesuaikan dengan stok (${maximumQuantity} pcs).`
            : result.message;

        window.CustomerCart.showToast(message, result.success ? 'success' : 'error');
    });
}
