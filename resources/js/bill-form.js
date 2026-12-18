// New bill form: search products, add rows, live totals and warnings.
// Totals mirror App\Models\Bill::calculate() (money in paise) so the screen matches the saved bill.

export function initBillForm(form) {
    const config = JSON.parse(document.getElementById('bill-form-config').textContent);
    const rowsBox = form.querySelector('[data-rows]');
    const template = document.getElementById('bill-row-template');
    const searchInput = form.querySelector('[data-product-search]');
    const results = form.querySelector('[data-search-results]');
    const gstToggle = form.querySelector('[data-gst-toggle]');
    const interState = form.querySelector('[data-inter-state]');
    const interStateRow = form.querySelector('[data-inter-state-row]');
    const customerGstin = form.querySelector('[data-customer-gstin]');
    const productsById = new Map(config.products.map((product) => [String(product.id), product]));
    let nextIndex = 0;

    const money = (paise) => config.currency + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const field = (row, name) => row.querySelector(`[data-field="${name}"]`);
    const rows = () => [...rowsBox.querySelectorAll('[data-row]')];

    function addRow({ productId = '', name = '', quantity = 1, unitPrice = '', gstRate = config.defaultGst } = {}) {
        const product = productId ? productsById.get(String(productId)) : null;
        const row = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;

        row.querySelectorAll('[data-field]').forEach((input) => {
            input.name = `items[${index}][${input.dataset.field}]`;
        });

        const gstSelect = field(row, 'gst_rate');
        const rates = [...new Set([...config.gstRates, Number(gstRate)])].sort((a, b) => a - b);
        rates.forEach((rate) => gstSelect.add(new Option(`${rate}%`, rate)));
        gstSelect.value = String(Number(gstRate));

        field(row, 'quantity').value = quantity;

        if (product) {
            field(row, 'product_id').value = product.id;
            field(row, 'name').remove();
            row.querySelector('[data-name-label]').textContent = product.name;
            row.querySelector('[data-meta]').textContent =
                [product.sku, product.brand, `${product.stock} in stock`, `Min ${money(Math.round(product.min * 100))}`].filter(Boolean).join(' · ');
            field(row, 'unit_price').value = unitPrice !== '' ? unitPrice : product.price;
        } else {
            field(row, 'product_id').remove();
            row.querySelector('[data-name-label]').remove();
            const nameInput = field(row, 'name');
            nameInput.classList.remove('hidden');
            nameInput.required = true;
            nameInput.value = name;
            row.querySelector('[data-meta]').textContent = 'Extra item · does not change stock';
            field(row, 'unit_price').value = unitPrice;
        }

        rowsBox.appendChild(row);
        refresh();

        return row;
    }

    function addProduct(product) {
        const existing = rows().find((row) => field(row, 'product_id')?.value === String(product.id));

        if (existing) {
            const quantity = field(existing, 'quantity');
            quantity.value = Number(quantity.value || 0) + 1;
            existing.classList.add('ring-2', 'ring-blue-400');
            setTimeout(() => existing.classList.remove('ring-2', 'ring-blue-400'), 600);
            refresh();
        } else {
            addRow({ productId: product.id, gstRate: product.gst });
        }
    }

    function quantityInBill(productId) {
        return rows()
            .filter((row) => field(row, 'product_id')?.value === String(productId))
            .reduce((sum, row) => sum + Number(field(row, 'quantity').value || 0), 0);
    }

    function refresh() {
        const isGst = gstToggle.checked;
        const isInterState = isGst && interState.checked;
        let taxable = 0;
        let tax = 0;
        let hasBlockingProblem = false;

        interStateRow.classList.toggle('hidden', !isGst);

        rows().forEach((row) => {
            const quantity = Math.max(0, parseInt(field(row, 'quantity').value || '0', 10));
            const priceValue = field(row, 'unit_price').value;
            const price = Number(priceValue || 0);
            const rate = isGst ? Number(field(row, 'gst_rate').value || 0) : 0;
            const gross = Math.round(price * 100) * quantity;
            let lineTaxable = gross;
            let lineTax = 0;

            if (rate > 0 && config.pricesIncludeGst) {
                lineTaxable = Math.round((gross * 100) / (100 + rate));
                lineTax = gross - lineTaxable;
            } else if (rate > 0) {
                lineTax = Math.round((gross * rate) / 100);
            }

            taxable += lineTaxable;
            tax += lineTax;
            row.querySelector('[data-line-total]').textContent = money(lineTaxable + lineTax);
            row.querySelector('[data-gst-cell]').classList.toggle('invisible', !isGst);

            const warning = row.querySelector('[data-warning]');
            const product = productsById.get(field(row, 'product_id')?.value ?? '');
            let message = '';
            let blocking = false;

            if (product) {
                const totalQuantity = quantityInBill(product.id);
                if (totalQuantity > product.stock) {
                    message = `Only ${product.stock} in stock.`;
                    blocking = true;
                } else if (priceValue !== '' && price < product.min) {
                    message = config.isAdmin
                        ? `Below minimum price (${money(Math.round(product.min * 100))}). Allowed for admin.`
                        : `Price cannot be below the minimum ${money(Math.round(product.min * 100))}.`;
                    blocking = !config.isAdmin;
                }
            }

            hasBlockingProblem ||= blocking;
            warning.textContent = message;
            warning.classList.toggle('hidden', message === '');
            warning.className = warning.className.replace(/\b(bg|text)-(red|amber)-\d+\b/g, '').trim();
            if (message) {
                warning.classList.add(...(blocking ? ['bg-red-50', 'text-red-700'] : ['bg-amber-50', 'text-amber-800']));
            }
        });

        const exact = taxable + tax;
        const rounded = Math.round(exact / 100) * 100;
        const count = rows().length;

        form.querySelector('[data-item-count]').textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
        form.querySelector('[data-empty]').classList.toggle('hidden', count > 0);
        form.querySelector('[data-grand-total]').textContent = money(rounded);
        form.querySelector('[data-tax-line]').textContent = isGst
            ? `Taxable ${money(taxable)} + ${isInterState ? 'IGST' : 'CGST/SGST'} ${money(tax)}`
            : 'Simple bill (no GST)';
        form.querySelector('[data-submit]').disabled = count === 0 || hasBlockingProblem;
    }

    function showResults() {
        const words = searchInput.value.toLowerCase().split(/\s+/).filter(Boolean);
        results.innerHTML = '';

        if (words.length === 0) {
            results.classList.add('hidden');
            return;
        }

        const matches = config.products
            .filter((product) => {
                const haystack = `${product.name} ${product.sku} ${product.brand ?? ''}`.toLowerCase();
                return words.every((word) => haystack.includes(word));
            })
            .slice(0, 8);

        if (matches.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-3 py-3 text-sm text-slate-500';
            empty.textContent = 'No product found. Use "Add other item" for things not in stock.';
            results.appendChild(empty);
        }

        matches.forEach((product) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'w-full text-left px-3 py-2.5 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none';
            button.disabled = product.stock <= 0;

            const name = document.createElement('span');
            name.className = 'block text-sm font-semibold ' + (product.stock > 0 ? 'text-slate-900' : 'text-slate-400');
            name.textContent = product.name;

            const meta = document.createElement('span');
            meta.className = 'block text-xs text-slate-500';
            meta.textContent = `${product.sku} · ${money(Math.round(product.price * 100))} · ${product.stock > 0 ? `${product.stock} in stock` : 'Out of stock'}`;

            button.append(name, meta);
            button.addEventListener('click', () => {
                addProduct(product);
                searchInput.value = '';
                results.classList.add('hidden');
                searchInput.focus();
            });
            results.appendChild(button);
        });

        results.classList.remove('hidden');
    }

    searchInput.addEventListener('input', showResults);
    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            results.querySelector('button:not([disabled])')?.click();
        } else if (event.key === 'Escape') {
            results.classList.add('hidden');
        }
    });
    document.addEventListener('click', (event) => {
        if (!results.contains(event.target) && event.target !== searchInput) {
            results.classList.add('hidden');
        }
    });

    form.querySelector('[data-add-custom]').addEventListener('click', () => {
        field(addRow(), 'name').focus();
    });

    rowsBox.addEventListener('input', refresh);
    rowsBox.addEventListener('change', refresh);
    rowsBox.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove]');
        if (remove) {
            remove.closest('[data-row]').remove();
            refresh();
        }
    });

    gstToggle.addEventListener('change', refresh);
    interState.addEventListener('change', refresh);
    customerGstin.addEventListener('input', () => {
        const code = customerGstin.value.trim().slice(0, 2);
        if (config.shopStateCode && /^\d{2}$/.test(code) && customerGstin.value.trim().length >= 2) {
            interState.checked = code !== config.shopStateCode;
            refresh();
        }
    });

    form.addEventListener('submit', (event) => {
        if (rows().length === 0) {
            event.preventDefault();
            searchInput.focus();
            return;
        }
        form.querySelector('[data-submit]').disabled = true;
        form.querySelector('[data-submit]').textContent = 'Saving...';
    });

    // Bring back the items after a validation error.
    config.oldItems.forEach((item) => {
        if (item.product_id && productsById.has(String(item.product_id))) {
            addRow({ productId: item.product_id, quantity: item.quantity, unitPrice: item.unit_price ?? '', gstRate: item.gst_rate ?? config.defaultGst });
        } else if (!item.product_id && item.name) {
            addRow({ name: item.name, quantity: item.quantity, unitPrice: item.unit_price ?? '', gstRate: item.gst_rate ?? config.defaultGst });
        }
    });

    refresh();
}
