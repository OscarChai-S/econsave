const categories = ['All products', 'Fresh produce', 'Meat & seafood', 'Dairy & eggs', 'Bakery', 'Drinks', 'Household'];
const categorySlugs = ['', 'fresh-produce', 'meat-seafood', 'dairy-eggs', 'bakery', 'drinks', 'household'];
const catalog = [
    { name: 'Local bananas', category: 1, cents: 350, unit: 'per kg' },
    { name: 'Cameron tomatoes', category: 1, cents: 590, unit: 'per 500 g' },
    { name: 'Grade A eggs', category: 3, cents: 480, unit: 'per 10 pcs' },
    { name: 'Wholemeal bread', category: 4, cents: 450, unit: 'per loaf' },
    { name: 'Fresh prawns', category: 2, cents: 2400, unit: 'per 500 g', outOfStock: true },
    { name: 'Green spinach', category: 1, cents: 280, unit: 'per bunch' },
    { name: 'Orange juice 1 L', category: 5, cents: 690, unit: 'each' },
    { name: 'Dish soap', category: 6, cents: 390, unit: 'each' },
    { name: 'Butter croissant', category: 4, cents: 290, unit: 'each' }
];
const price = cents => `RM ${(cents / 100).toFixed(2)}`;
const photoPosition = index => `--photo-x: ${(index % 3) * 50}%; --photo-y: ${Math.floor(index / 3) * 50}%`;
