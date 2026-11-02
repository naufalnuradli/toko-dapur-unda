const searchInputs = [...document.querySelectorAll('[data-product-search]')];
const categoryButtons = [...document.querySelectorAll('button[data-category]')];
const productCards = [...document.querySelectorAll('[data-product-card]')];
const emptyState = document.querySelector('[data-empty-state]');
const interactiveCardElements = 'a, button, input, select, textarea, [role="button"], [role="link"]';
const entranceElements = [
    ...document.querySelectorAll('.site-header, .hero, .catalog-tools, .product-card'),
];

let activeCategory = 'all';
let searchTerm = '';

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
