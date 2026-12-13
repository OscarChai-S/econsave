const arrivals = document.querySelector('#arrivals');
const featured = [0, 1, 2, 3];

arrivals.innerHTML = featured.map(index => {
    const item = catalog[index];
    const href = `shop/index.html?q=${encodeURIComponent(item.name)}`;
    return `<article class="product">
        <a class="photo" href="${href}" style="${photoPosition(index)}" aria-label="Shop ${item.name}"></a>
        <div class="product-body">
            <h3><a href="${href}">${item.name}</a></h3>
            <p class="pricing"><span class="price">${price(item.cents)}</span><span class="unit">${item.unit}</span></p>
        </div>
    </article>`;
}).join('');
