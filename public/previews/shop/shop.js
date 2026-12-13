const sortLabels = { low: 'Price ↑', high: 'Price ↓', name: 'Name A–Z' };
const defaults = { sort: '', min: '', max: '', stock: false };
const params = new URLSearchParams(window.location.search);
let filters = { ...defaults };
let category = Math.max(0, categorySlugs.indexOf(params.get('category')));
const basket = new Map();

const search = document.querySelector('#search');
search.value = params.get('q') || '';
const categoryBar = document.querySelector('#categories');
const grid = document.querySelector('#products');
const summary = document.querySelector('#results');
const activeFilters = document.querySelector('#active-filters');
const filterDialog = document.querySelector('#filters');
const filterForm = document.querySelector('#filter-form');
const fields = filterForm.elements;
const basketDialog = document.querySelector('#basket');
const basketItems = document.querySelector('#basket-items');
const basketButton = document.querySelector('#open-cart');
const plus = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

categories.forEach((label, index) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'category';
    button.textContent = label;
    button.addEventListener('click', () => {
        category = index;
        renderProducts();
    });
    categoryBar.append(button);
});

function renderProducts() {
    const query = search.value.trim().toLowerCase();
    const results = catalog.map((item, index) => ({ ...item, index })).filter(item =>
        (!category || item.category === category)
        && (!query || `${item.name} ${categories[item.category]}`.toLowerCase().includes(query))
        && (filters.min === '' || item.cents >= Math.round(Number(filters.min) * 100))
        && (filters.max === '' || item.cents <= Math.round(Number(filters.max) * 100))
        && (!filters.stock || !item.outOfStock)
    );
    if (filters.sort === 'low') results.sort((first, second) => first.cents - second.cents);
    if (filters.sort === 'high') results.sort((first, second) => second.cents - first.cents);
    if (filters.sort === 'name') results.sort((first, second) => first.name.localeCompare(second.name));

    Array.from(categoryBar.children).forEach((button, index) => button.setAttribute('aria-pressed', index === category));
    summary.textContent = `${results.length} ${results.length === 1 ? 'product' : 'products'}`;
    activeFilters.replaceChildren();
    const tags = {
        sort: sortLabels[filters.sort],
        min: filters.min !== '' ? `From ${price(Number(filters.min) * 100)}` : '',
        max: filters.max !== '' ? `Up to ${price(Number(filters.max) * 100)}` : '',
        stock: filters.stock ? 'In stock' : ''
    };
    for (const [key, label] of Object.entries(tags)) {
        if (!label) continue;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'chip';
        button.textContent = `${label} ×`;
        button.setAttribute('aria-label', `Remove ${label} filter`);
        button.addEventListener('click', () => {
            filters[key] = defaults[key];
            renderProducts();
            document.querySelector('#open-filters').focus();
        });
        activeFilters.append(button);
    }
    grid.innerHTML = results.map(item => `
        <article class="product">
            <div class="photo" style="${photoPosition(item.index)}" aria-hidden="true"></div>
            <div class="product-body">
                <h2>${item.name}</h2>
                <div class="product-bottom">
                    <p class="pricing"><span class="price">${price(item.cents)}</span><span class="unit">${item.unit}</span></p>
                    ${item.outOfStock ? '<span class="sold-out">Out of stock</span>' :
                        `<button class="add" type="button" data-add="${item.index}" aria-label="Add ${item.name} to basket">${plus} Add</button>`}
                </div>
            </div>
        </article>
    `).join('') || '<div class="empty"><p>No groceries match. Try a different search or clear your filters.</p><button class="text-button" type="button" data-clear>Clear all</button></div>';
}

function renderBasket() {
    const total = [...basket.values()].reduce((count, quantity) => count + quantity, 0);
    basketButton.setAttribute('aria-label', `Basket, ${total} ${total === 1 ? 'item' : 'items'}`);
    document.querySelector('#cart-count').textContent = total;
    basketItems.innerHTML = [...basket].map(([index, quantity]) => {
        const item = catalog[index];
        return `<div class="basket-line">
            <div><strong>${item.name}</strong><p>${price(item.cents * quantity)}</p></div>
            <div class="quantity">
                <button type="button" data-index="${index}" data-change="-1" aria-label="Remove one ${item.name}">−</button>
                <span>${quantity}</span>
                <button type="button" data-index="${index}" data-change="1" aria-label="Add one ${item.name}">+</button>
            </div>
        </div>`;
    }).join('') || '<p>Your basket is empty.</p>';
    const subtotal = [...basket].reduce((sum, [index, quantity]) => sum + catalog[index].cents * quantity, 0);
    document.querySelector('#basket-total').innerHTML = total ? `<span>Subtotal</span><span>${price(subtotal)}</span>` : '';
}

document.querySelector('#search-form').addEventListener('submit', event => {
    event.preventDefault();
    renderProducts();
});
search.addEventListener('input', renderProducts);
grid.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.hasAttribute('data-clear')) {
        filters = { ...defaults };
        search.value = '';
        category = 0;
        renderProducts();
        categoryBar.firstElementChild.focus();
        return;
    }
    const index = Number(button.dataset.add);
    const quantity = (basket.get(index) || 0) + 1;
    basket.set(index, quantity);
    renderBasket();
    document.querySelector('#basket-status').textContent = `${catalog[index].name} added. ${quantity} in your basket.`;
    button.animate([{ opacity: .65 }, { opacity: 1 }], { duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220 });
});

document.querySelector('#open-filters').addEventListener('click', () => {
    fields.sort.value = filters.sort;
    fields.min.value = filters.min;
    fields.max.value = filters.max;
    fields.stock.checked = filters.stock;
    fields.max.setCustomValidity('');
    filterDialog.showModal();
});
filterForm.addEventListener('input', () => fields.max.setCustomValidity(''));
filterForm.addEventListener('submit', event => {
    event.preventDefault();
    if (fields.max.value !== '' && Number(fields.max.value) < Number(fields.min.value)) {
        fields.max.setCustomValidity('Maximum price must be at least the minimum price.');
        fields.max.reportValidity();
        return;
    }
    filters = { sort: fields.sort.value, min: fields.min.value, max: fields.max.value, stock: fields.stock.checked };
    filterDialog.close();
    renderProducts();
});
document.querySelector('#reset-filters').addEventListener('click', () => {
    filterForm.reset();
    fields.max.setCustomValidity('');
    fields.sort.focus();
});

basketButton.addEventListener('click', () => basketDialog.showModal());
basketItems.addEventListener('click', event => {
    const button = event.target.closest('button[data-index]');
    if (!button) return;
    const index = Number(button.dataset.index);
    const quantity = basket.get(index) + Number(button.dataset.change);
    if (quantity > 0) basket.set(index, quantity);
    else basket.delete(index);
    renderBasket();
    const nextFocus = basketItems.querySelector(`[data-index="${index}"][data-change="${button.dataset.change}"]`)
        || basketItems.querySelector('button') || basketDialog.querySelector('[data-close]');
    nextFocus.focus();
});
for (const dialog of [filterDialog, basketDialog]) {
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
}

renderProducts();
renderBasket();
categoryBar.children[category].scrollIntoView({ block: 'nearest', inline: 'nearest' });
