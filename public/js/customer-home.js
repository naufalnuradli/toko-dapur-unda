const searchInputs = [...document.querySelectorAll('[data-product-search]')];
const categoryButtons = [...document.querySelectorAll('[data-category]')];
const productCards = [...document.querySelectorAll('[data-product-card]')];
const emptyState = document.querySelector('[data-empty-state]');

let activeCategory = 'all';
let searchTerm = '';

function filterProducts() {
    let visibleProducts = 0;

    productCards.forEach((card) => {
        const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
        const matchesSearch = card.textContent.toLowerCase().includes(searchTerm);
        const isVisible = matchesCategory && matchesSearch;

        card.hidden = !isVisible;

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
