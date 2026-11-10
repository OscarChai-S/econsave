// ---------- Mobile menu ----------
function enhanceFormAccessibility(root = document) {
    root.querySelectorAll('.field').forEach(field => {
        const input = field.querySelector('input:not([type="hidden"]), select, textarea');
        const error = field.querySelector('.field-error');
        if (!input || !input.id || !error) return;
        error.id = error.id || input.id + '-error';
        const described = new Set((input.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
        described.add(error.id);
        input.setAttribute('aria-describedby', [...described].join(' '));
        if (error.textContent.trim()) input.setAttribute('aria-invalid', 'true');
    });
    root.querySelectorAll('form').forEach(form => {
        const errors = [...form.querySelectorAll('.field-error')].filter(error => error.textContent.trim());
        if (!errors.length || form.querySelector('.form-error-summary')) return;
        const summary = document.createElement('div');
        summary.className = 'alert alert-error form-error-summary';
        summary.setAttribute('role', 'alert');
        summary.tabIndex = -1;
        summary.textContent = 'Please check ' + errors.length + ' highlighted field' + (errors.length === 1 ? '.' : 's.');
        form.prepend(summary);
        if (form.offsetParent !== null) summary.focus();
    });
}
enhanceFormAccessibility();

(function () {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('nav');
    if (!toggle || !nav) return;
    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            nav.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!nav.contains(event.target) && !toggle.contains(event.target)) {
            nav.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
})();

(function () {
    const header = document.querySelector('.site-header');
    if (!header) return;
    function measure() {
        document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
    }
    measure();
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(header);
    window.addEventListener('resize', measure);
    const home = document.getElementById('home');
    const categories = document.getElementById('categories');
    const nav = document.getElementById('nav');
    const homeLink = nav?.querySelector('[data-home-section="home"]');
    if (!home || !categories || !homeLink) return;

    function sectionTop(section) {
        return section === 'home' ? 0 : window.scrollY + categories.getBoundingClientRect().top - header.offsetHeight;
    }

    function navigate(section) {
        nav.classList.remove('open');
        document.querySelector('.nav-toggle')?.setAttribute('aria-expanded', 'false');
        window.scrollTo({
            top: sectionTop(section),
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
        });
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        const url = new URL(link.href);
        const homeUrl = new URL(homeLink.href);
        if (url.origin !== homeUrl.origin || url.pathname.replace(/\/$/, '') !== homeUrl.pathname.replace(/\/$/, '') || url.search) return;
        if (url.hash && url.hash !== '#home' && url.hash !== '#categories') return;
        event.preventDefault();
        if (url.href !== location.href) history.pushState(null, '', url.href);
        navigate(url.hash === '#categories' ? 'categories' : 'home');
    });
    window.addEventListener('popstate', () => navigate(location.hash === '#categories' ? 'categories' : 'home'));
    window.addEventListener('hashchange', () => navigate(location.hash === '#categories' ? 'categories' : 'home'));
})();

function showCartFeedback(message, type = 'ok') {
    document.querySelectorAll('.toast').forEach(toast => toast.remove());
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + (type === 'error' ? 'error' : 'ok');
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-atomic', 'true');
    toast.textContent = message;
    document.body.append(toast);
    setTimeout(() => toast.remove(), 5200);
}

function updateCartBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach(badge => {
        badge.textContent = count > 99 ? '99+' : count;
        badge.hidden = count === 0;
        badge.setAttribute('aria-label', count + (count === 1 ? ' item' : ' items'));
    });
}

async function submitCartRequest(form, data) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            signal: controller.signal,
            keepalive: true
        });
        if (!response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Your cart could not be confirmed. Check your cart or refresh the page before trying again.');
        }
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || 'Your cart could not be updated. Please try again.');
        return result;
    } finally {
        clearTimeout(timeout);
    }
}

function validateQuantity(input) {
    const quantity = Number(input.value);
    const maximum = Number(input.max) || 99;
    let message = '';
    if (input.validity.badInput || !/^[0-9]+$/.test(input.value) || !Number.isInteger(quantity)) {
        message = 'Enter a whole number, such as 1 or 2. Decimals are not allowed.';
    } else if (quantity < 1 || quantity > maximum) {
        message = 'Enter a whole number from 1 to ' + maximum + ', based on available stock.';
    }
    input.setCustomValidity(message);
    const error = document.getElementById(input.getAttribute('aria-describedby'));
    if (error) error.textContent = message;
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    return message;
}

document.addEventListener('input', event => {
    if (event.target.matches('[data-quantity]')) validateQuantity(event.target);
});
document.addEventListener('change', event => {
    if (event.target.matches('[data-quantity]')) validateQuantity(event.target);
});

document.addEventListener('submit', async event => {
    const form = event.target.closest('[data-cart-add]');
    if (!form) return;
    event.preventDefault();
    const quantity = form.querySelector('[data-quantity]');
    if (quantity && validateQuantity(quantity)) {
        quantity.reportValidity();
        return;
    }
    if (form.getAttribute('aria-busy') === 'true') return;
    const button = form.querySelector('button[type="submit"]');
    const data = new FormData(form);
    const label = button.textContent;
    button.disabled = true;
    button.textContent = 'Adding…';
    form.setAttribute('aria-busy', 'true');
    try {
        const result = await submitCartRequest(form, data);
        updateCartBadge(result.count);
        showCartFeedback(result.message, result.type);
    } catch (error) {
        showCartFeedback(error.name === 'AbortError' || error instanceof TypeError
            ? 'Could not confirm your cart. Check your cart before trying again.'
            : error.message, 'error');
    } finally {
        button.disabled = false;
        button.textContent = label;
        form.removeAttribute('aria-busy');
    }
});

(function () {
    const pending = new Set();
    let mutationQueue = Promise.resolve();

    function buttonsFor(id) {
        return [...document.querySelectorAll('[data-favorite-button]')].filter(button => button.dataset.favoriteId === id);
    }

    function syncFavorites(ids) {
        const favorites = new Set(ids.map(String));
        document.querySelectorAll('[data-favorite-form]').forEach(form => {
            form.elements.favorite.value = favorites.has(form.dataset.favoriteId) ? '0' : '1';
        });
        document.querySelectorAll('[data-favorite-button]').forEach(button => {
            const favorite = favorites.has(button.dataset.favoriteId);
            const label = (favorite ? 'Remove ' : 'Add ') + button.dataset.favoriteName + (favorite ? ' from favorites' : ' to favorites');
            button.setAttribute('aria-pressed', String(favorite));
            button.setAttribute('aria-label', label);
            button.title = label;
        });
    }

    document.addEventListener('submit', async event => {
        const form = event.target.closest('[data-favorite-form]');
        if (!form) return;
        event.preventDefault();
        const id = form.dataset.favoriteId;
        if (pending.has(id)) return;
        pending.add(id);
        const data = new FormData(form);
        const focusedButton = buttonsFor(id).find(button => button === document.activeElement);
        buttonsFor(id).forEach(button => { button.disabled = true; });
        form.setAttribute('aria-busy', 'true');
        const previousMutation = mutationQueue;
        let releaseMutation;
        mutationQueue = new Promise(resolve => { releaseMutation = resolve; });
        await previousMutation;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal
            });
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Your favorites could not be confirmed. Refresh the page and try again.');
            }
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'Your favorites could not be updated. Try again.');
            syncFavorites(result.favorites);
            const grid = document.querySelector('[data-favorites-grid]');
            const card = grid?.querySelector('[data-favorite-card="' + id + '"]');
            if (card && !result.favorites.map(String).includes(id)) {
                const focused = focusedButton && (document.activeElement === document.body || card.contains(document.activeElement));
                const next = card.nextElementSibling?.querySelector('[data-favorite-button]:not(:disabled)')
                    || card.previousElementSibling?.querySelector('[data-favorite-button]:not(:disabled)');
                card.remove();
                const count = grid.children.length;
                grid.hidden = count === 0;
                document.querySelector('[data-favorites-empty]').hidden = count !== 0;
                document.querySelector('[data-favorites-count]').textContent = count + (count === 1 ? ' favorite' : ' favorites');
                if (focused) (next || document.querySelector('[data-favorites-heading]')).focus();
            }
            showCartFeedback(result.message);
        } catch (error) {
            showCartFeedback(error.name === 'AbortError' || error instanceof TypeError
                ? 'Could not confirm your favorites. Refresh the page to check before trying again.'
                : error.message, 'error');
        } finally {
            clearTimeout(timeout);
            pending.delete(id);
            buttonsFor(id).forEach(button => { button.disabled = false; });
            form.removeAttribute('aria-busy');
            if (focusedButton?.isConnected && document.activeElement === document.body) focusedButton.focus();
            releaseMutation();
        }
    });
})();

// ---------- Settings pop-up (gear icon) ----------
(function () {
    const btn = document.getElementById('user-menu-btn');
    const panel = document.getElementById('user-menu-panel');
    if (!btn || !panel) return;
    function setOpen(open) {
        panel.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open);
        if (open) {
            document.getElementById('nav')?.classList.remove('open');
            document.querySelector('.nav-toggle')?.setAttribute('aria-expanded', 'false');
        }
    }
    btn.addEventListener('click', e => {
        e.stopPropagation();
        setOpen(!panel.classList.contains('open'));
    });
    document.addEventListener('click', e => {
        if (!panel.contains(e.target) && !btn.contains(e.target)) setOpen(false);
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && panel.classList.contains('open')) { setOpen(false); btn.focus(); }
    });
})();

(function () {
    const date = document.getElementById('co_date');
    const slot = document.getElementById('co_slot');
    if (!date || !slot) return;
    const options = [...slot.querySelectorAll('option[data-date]')];
    const placeholder = slot.querySelector('option[value=""]');
    function updateTimes() {
        let available = false;
        options.forEach(option => {
            const matches = option.dataset.date === date.value;
            option.disabled = !matches;
            option.hidden = !matches;
            option.textContent = option.dataset.time;
            if (matches) available = true;
        });
        if (slot.selectedOptions[0]?.disabled) slot.value = '';
        slot.disabled = !available;
        placeholder.textContent = available ? 'Choose a delivery time' : (date.value ? 'No delivery times on this date' : 'Choose a delivery date first');
    }
    date.addEventListener('change', updateTimes);
    updateTimes();
})();

// ---------- Colour vision mode (Settings page) ----------
(function () {
    const radios = document.querySelectorAll('input[name="cb_mode"]');
    if (!radios.length) return;
    let saved = 'default';
    try { saved = localStorage.getItem('econsave_cb') || 'default'; } catch (e) {}
    radios.forEach(r => {
        r.checked = (r.value === saved);
        r.addEventListener('change', () => {
            if (r.value === 'default') document.documentElement.removeAttribute('data-cb');
            else document.documentElement.setAttribute('data-cb', r.value);
            try { localStorage.setItem('econsave_cb', r.value); } catch (e) {}
            const note = document.getElementById('cb-saved');
            if (note) note.textContent = 'Saved on this device.';
        });
    });
})();

// ---------- Form validation (login + create account). The server repeats the same checks. ----------
(function () {
    const forms = document.querySelectorAll('form[data-mode]');
    if (!forms.length) return;

    const rules = {
        username: value => /^[a-z][a-z0-9._-]{2,31}$/i.test(value.trim())
            || 'Use 3 to 32 characters: start with a letter, then use letters, numbers, dots, underscores or hyphens.',
        identifier: value => value.includes('@') ? rules.email(value) : rules.username(value),
        full_name: v => /^\p{L}[\p{L}\s.'-]{1,59}$/u.test(v.trim()) || 'Enter your full name (2 to 60 letters).',
        email: value => {
            const email = value.trim();
            if (!email) return 'Enter your email address, for example name@example.com.';
            if (email.length > 120) return 'Use an email address with no more than 120 characters.';
            if (/\s/.test(email)) return 'Remove spaces from your email address, for example name@example.com.';
            if ((email.match(/@/g) || []).length !== 1) return 'Include one @ between your name and domain, for example name@example.com.';
            const [name, domain] = email.split('@');
            if (!name) return 'Enter the name before @, for example name@example.com.';
            if (!domain || !domain.includes('.')) return 'Include a complete domain after @, for example example.com.';
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
                || 'Check the email spelling and punctuation. Use a format like name@example.com.';
        },
        phone: v => /^(\+?60|0)1\d{8,9}$/.test(v.replace(/[\s-]/g, '')) || 'Enter a valid Malaysian mobile number, e.g. 012-345 6789.',
        password: (v, form) => {
            if (form.dataset.mode === 'login') return v !== '' || 'Enter your password.';
            return (v.length >= 8 && new TextEncoder().encode(v).length <= 72 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v))
                || 'Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.';
        },
        confirm_password: (v, form) => (v !== '' && v === form.elements.password.value) || 'Passwords do not match.'
    };

    function check(form, input) {
        const result = rules[input.name](input.value, form);
        const msg = result === true ? '' : result;
        const out = form.querySelector('.field-error[data-for="' + input.name + '"]');
        if (out) out.textContent = msg;
        if (msg) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
        return !msg;
    }

    forms.forEach(form => {
        const inputs = [...form.querySelectorAll('input[name]')].filter(i => rules[i.name]);
        inputs.forEach(i => {
            i.addEventListener('blur', () => check(form, i));
            i.addEventListener('input', () => { if (i.hasAttribute('aria-invalid')) check(form, i); });
        });
        form.addEventListener('submit', e => {
            let firstBad = null;
            inputs.forEach(i => { if (!check(form, i) && !firstBad) firstBad = i; });
            if (firstBad) { e.preventDefault(); firstBad.focus(); }
        });
    });
})();

// ---------- Log in / Create account tabs ----------
// The card height follows the open panel, so there is no empty space and the page does not jump.
// (Without JavaScript the tabs are normal links to /auth/login and /auth/register.)
(function () {
    const bar = document.getElementById('auth-tabs');
    const panels = document.querySelector('.panels');
    if (!bar || !panels) return;
    const tabs = bar.querySelectorAll('a');

    function fit(animate) {
        const active = panels.querySelector('.panel.is-active');
        if (!active) return;
        panels.style.transition = animate ? '' : 'none';
        panels.style.height = active.offsetHeight + 'px';
        if (!animate) { void panels.offsetHeight; panels.style.transition = ''; }
    }

    panels.classList.add('is-sized');
    fit(false);
    window.addEventListener('load', () => fit(false));
    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(() => fit(false));   // errors or the vendor fields opening change the height
        panels.querySelectorAll('.panel').forEach(p => ro.observe(p));
    }

    tabs.forEach(tab => tab.addEventListener('click', e => {
        e.preventDefault();
        bar.dataset.active = tab.dataset.tab;
        tabs.forEach(t => {
            const active = t === tab;
            if (active) t.setAttribute('aria-current', 'page'); else t.removeAttribute('aria-current');
            document.getElementById('panel-' + t.dataset.tab).classList.toggle('is-active', active);
        });
        fit(true);
        history.replaceState(null, '', tab.href);
        document.title = tab.dataset.title;
    }));
})();

// ---------- Sort menus send themselves when changed ----------
document.addEventListener('change', e => {
    const sel = e.target.closest('select[data-autosubmit]');
    if (sel && sel.form) sel.form.submit();
});

// ---------- Pop-ups (they use event delegation, so they keep working after a page part is swapped) ----------
document.addEventListener('click', e => {
    const open = e.target.closest('[data-open-dialog]');
    if (open) {
        const d = document.getElementById(open.dataset.openDialog);
        if (d && d.showModal) d.showModal();
        return;
    }
    // "Why?" pop-up: used to suspend or reject someone, or reject a product
    const reason = e.target.closest('[data-reason-open]');
    if (reason) {
        const d = document.getElementById('reason-dialog');
        if (!d || !d.showModal) return;
        const f = d.querySelector('form');
        f.action = reason.dataset.url;
        f.elements.id.value = reason.dataset.id;
        const extra = f.querySelector('[data-extra]');
        extra.name = reason.dataset.field;
        extra.value = reason.dataset.value;
        d.querySelector('[data-reason-title]').textContent = reason.dataset.title;
        d.querySelector('[data-reason-sub]').textContent = reason.dataset.sub;
        d.querySelector('[data-reason-confirm]').textContent = reason.dataset.confirm;
        f.elements.reason.value = '';
        d.showModal();
        f.elements.reason.focus();
        return;
    }
    // "Change role" pop-up
    const role = e.target.closest('[data-role-open]');
    if (role) {
        const d = document.getElementById('role-dialog');
        if (!d || !d.showModal) return;
        const f = d.querySelector('form');
        f.elements.id.value = role.dataset.id;
        f.elements.role.value = role.dataset.role;
        d.querySelector('[data-role-name]').textContent = role.dataset.name;
        d.showModal();
        return;
    }
    // Add / edit address pop-up (the Add button sends empty values)
    const addr = e.target.closest('[data-address-open]');
    if (addr) {
        const d = document.getElementById('address-dialog');
        if (!d || !d.showModal || addr.disabled) return;
        const f = d.querySelector('form');
        ['id', 'label', 'recipient', 'phone', 'line', 'city', 'postcode'].forEach(name => { f.elements[name].value = addr.dataset[name] || ''; });
        d.querySelector('[data-address-title]').textContent = addr.dataset.id ? 'Edit address' : 'Add an address';
        d.querySelectorAll('.field-error').forEach(p => { p.textContent = ''; });
        d.querySelectorAll('[aria-invalid]').forEach(i => i.removeAttribute('aria-invalid'));
        d.showModal();
        f.elements.label.focus();
        return;
    }
    const close = e.target.closest('[data-close]');
    if (close) {
        const d = close.closest('dialog');
        if (d) d.close();
        return;
    }
    if (e.target.tagName === 'DIALOG') e.target.close();      // a click on the dark backdrop
});
document.querySelectorAll('dialog[data-open]').forEach(d => { if (d.showModal) d.showModal(); });   // e.g. the add-user form with errors

// ---------- Live search: the list updates as you type, without reloading the page ----------
(function () {
    let timer = null;
    let token = 0;
    const confirmedPrices = new WeakMap();
    const syncShopSort = enhanceShopSort();

    function enhanceShopSort() {
        const select = document.getElementById('shop-sort');
        if (!select) return () => {};
        const wrapper = document.createElement('div');
        wrapper.className = 'sort-select';
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = 'shop-sort-button';
        trigger.className = 'sort-trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-controls', 'shop-sort-options');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-labelledby', 'shop-sort-label shop-sort-value');
        trigger.innerHTML = '<span id="shop-sort-value"></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        const selectedText = trigger.querySelector('span');
        const menu = document.createElement('div');
        menu.id = 'shop-sort-options';
        menu.className = 'sort-options';
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-labelledby', 'shop-sort-label');
        menu.hidden = true;
        let activeIndex = select.selectedIndex;
        let search = '';
        let searchTime = 0;
        const options = [...select.options].map((option, index) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.id = 'shop-sort-option-' + index;
            item.className = 'sort-option';
            item.tabIndex = -1;
            item.setAttribute('role', 'option');
            item.innerHTML = '<span></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
            item.querySelector('span').textContent = option.textContent;
            item.addEventListener('click', () => choose(index));
            item.addEventListener('pointermove', () => setActive(index));
            menu.append(item);
            return item;
        });
        select.before(wrapper);
        wrapper.append(trigger, menu, select);

        function setActive(index) {
            activeIndex = (index + options.length) % options.length;
            options.forEach((option, optionIndex) => option.classList.toggle('is-active', optionIndex === activeIndex));
            if (!menu.hidden) {
                trigger.setAttribute('aria-activedescendant', options[activeIndex].id);
                options[activeIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        function sync() {
            selectedText.textContent = select.options[select.selectedIndex].textContent;
            options.forEach((option, index) => option.setAttribute('aria-selected', String(index === select.selectedIndex)));
            setActive(select.selectedIndex);
        }

        function close() {
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-activedescendant');
        }

        function open() {
            menu.hidden = false;
            menu.style.maxHeight = '260px';
            const bounds = trigger.getBoundingClientRect();
            const headerBottom = document.querySelector('.site-header')?.getBoundingClientRect().bottom || 0;
            const above = bounds.top - Math.max(12, headerBottom + 8);
            const below = window.innerHeight - bounds.bottom - 12;
            const opensUp = below < menu.scrollHeight && above > below;
            wrapper.classList.toggle('opens-up', opensUp);
            menu.style.maxHeight = Math.max(44, Math.min(260, (opensUp ? above : below) - 8)) + 'px';
            trigger.setAttribute('aria-expanded', 'true');
            setActive(select.selectedIndex);
        }

        function choose(index) {
            const changed = select.selectedIndex !== index;
            select.selectedIndex = index;
            sync();
            close();
            trigger.focus();
            if (changed) select.dispatchEvent(new Event('input', { bubbles: true }));
        }

        trigger.addEventListener('click', () => menu.hidden ? open() : close());
        trigger.addEventListener('keydown', event => {
            if (event.key === 'Escape' || event.key === 'Tab') {
                if (event.key === 'Escape' && !menu.hidden) event.preventDefault();
                close();
                return;
            }
            if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter', ' '].includes(event.key)) {
                event.preventDefault();
                const wasClosed = menu.hidden;
                if (wasClosed) open();
                if (event.key === 'Home') setActive(0);
                else if (event.key === 'End') setActive(options.length - 1);
                else if (!wasClosed && event.key === 'ArrowDown') setActive(activeIndex + 1);
                else if (!wasClosed && event.key === 'ArrowUp') setActive(activeIndex - 1);
                else if (!wasClosed && (event.key === 'Enter' || event.key === ' ')) choose(activeIndex);
                return;
            }
            if (event.key.length !== 1 || event.ctrlKey || event.altKey || event.metaKey) return;
            event.preventDefault();
            const now = Date.now();
            search = now - searchTime > 700 ? event.key.toLowerCase() : search + event.key.toLowerCase();
            searchTime = now;
            if (menu.hidden) open();
            const query = [...search].every(character => character === search[0]) ? search[0] : search;
            const start = query.length === 1 ? activeIndex + 1 : activeIndex;
            for (let offset = 0; offset < options.length; offset++) {
                const index = (start + offset) % options.length;
                if (options[index].textContent.trim().toLowerCase().startsWith(query)) {
                    setActive(index);
                    break;
                }
            }
        });
        wrapper.addEventListener('focusout', event => {
            if (!wrapper.contains(event.relatedTarget)) close();
        });
        document.addEventListener('click', event => {
            if (!wrapper.contains(event.target)) close();
        });
        window.addEventListener('resize', close);
        select.addEventListener('change', sync);
        document.getElementById('shop-sort-label').htmlFor = trigger.id;
        select.hidden = true;
        sync();
        return sync;
    }

    function formatPrice(input) {
        if (input.value !== '' && Number.isFinite(input.valueAsNumber)) {
            input.value = input.valueAsNumber.toFixed(2);
        }
        confirmedPrices.set(input, input.value);
    }

    function validatePriceRange(form, showError = false) {
        const minimum = form?.querySelector('#shop-min');
        const maximum = form?.querySelector('#shop-max');
        if (!minimum || !maximum) return true;
        const invalid = Number.isFinite(minimum.valueAsNumber) && Number.isFinite(maximum.valueAsNumber)
            && maximum.valueAsNumber < minimum.valueAsNumber;
        const error = form.querySelector('#shop-price-error');
        if (error) {
            error.textContent = invalid ? 'Max price cannot be lower than Min price.' : '';
            error.hidden = !invalid;
        }
        if (invalid) {
            maximum.setAttribute('aria-invalid', 'true');
            if (showError) {
                const dialog = document.getElementById('shop-price-dialog');
                if (dialog?.showModal) {
                    if (!dialog.open) dialog.showModal();
                } else {
                    alert('Max price cannot be lower than Min price.');
                    maximum.focus();
                }
            }
            return false;
        }
        maximum.removeAttribute('aria-invalid');
        return !showError || (minimum.reportValidity() && maximum.reportValidity());
    }
    document.querySelectorAll('#shop-min, #shop-max').forEach(formatPrice);
    validatePriceRange(document.getElementById('shop-filters'));
    document.getElementById('shop-price-dialog')?.addEventListener('close', () => {
        document.getElementById('shop-max')?.focus();
    });

    // Builds /shop?q=milk from a form, leaving empty fields out so the address stays tidy
    function urlFor(form) {
        const params = new URLSearchParams();
        for (const [key, value] of new FormData(form)) {
            if (value !== '') params.append(key, value);
        }
        const query = params.toString();
        return form.action + (query ? '?' + query : '');
    }

    async function refresh(url, targetSelector, scrollUp) {
        const mine = ++token;
        const feedback = document.getElementById('live-feedback');
        const target = document.querySelector(targetSelector);
        if (target) target.setAttribute('aria-busy', 'true');
        if (feedback) { feedback.className = 'sr'; feedback.hidden = false; feedback.textContent = 'Updating results…'; }
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const res = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
            if (!res.ok) throw new Error('request failed');
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector(targetSelector);
            const old = document.querySelector(targetSelector);
            if (mine !== token) return;
            if (!fresh || !old) throw new Error('results unavailable');
            old.innerHTML = fresh.innerHTML;
            enhanceFormAccessibility(old);
            history.replaceState(null, '', url);
            const query = new URL(url, location.href).searchParams.get('q') || '';
            const header = document.getElementById('header-q');
            if (header) header.value = query;
            if (targetSelector === '#shop-results') {
                const form = document.getElementById('shop-filters');
                const freshForm = doc.getElementById('shop-filters');
                if (form && freshForm) [...form.elements].forEach(input => {
                    if (!input.name || input.name === 'q') return;
                    const freshInput = [...freshForm.elements].find(candidate => candidate.name === input.name && (candidate.type !== 'radio' || candidate.value === input.value));
                    if (!freshInput) return;
                    if (input.type === 'radio' || input.type === 'checkbox') input.checked = freshInput.checked;
                    else input.value = freshInput.value;
                });
                form?.querySelectorAll('#shop-min, #shop-max').forEach(formatPrice);
                validatePriceRange(form);
                syncShopSort();
            }
            if (feedback) {
                const summary = old.querySelector('[data-results-summary]');
                feedback.textContent = summary ? summary.textContent.replace(/\s+/g, ' ').trim() + '. Results updated.' : 'Results updated.';
            }
            if (scrollUp) {
                old.tabIndex = -1;
                old.focus({ preventScroll: true });
                old.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
            }
        } catch (err) {
            if (mine !== token || !feedback) return;
            feedback.className = 'wrap alert alert-error';
            feedback.textContent = 'Results could not be updated. Your previous results are still shown. ';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'btn-small';
            retry.textContent = 'Try again';
            retry.addEventListener('click', () => refresh(url, targetSelector, scrollUp));
            const fallback = document.createElement('a');
            fallback.href = url;
            fallback.textContent = 'Open results as a page';
            feedback.append(retry, document.createTextNode(' '), fallback);
        } finally {
            clearTimeout(timeout);
            if (mine === token && target) target.removeAttribute('aria-busy');
        }
    }

    function liveForm(target) {
        return target.form?.matches('[data-live]') ? target.form : target.closest('form[data-live]');
    }

    document.addEventListener('input', e => {
        const form = liveForm(e.target);
        if (!form) return;
        ++token;
        clearTimeout(timer);
        if (e.target.id === 'shop-min' || e.target.id === 'shop-max') {
            document.querySelector(form.dataset.live)?.removeAttribute('aria-busy');
            return;
        }
        timer = setTimeout(() => {
            if (validatePriceRange(form, true)) refresh(urlFor(form), form.dataset.live, false);
        }, 250);
    });

    function confirmPrice(event) {
        if (event.target.id === 'shop-min' || event.target.id === 'shop-max') {
            const form = liveForm(event.target);
            if (!form) return;
            if (confirmedPrices.get(event.target) === event.target.value && !event.target.validity.badInput) return;
            clearTimeout(timer);
            formatPrice(event.target);
            if (validatePriceRange(form, true)) refresh(urlFor(form), form.dataset.live, false);
        }
    }
    document.addEventListener('change', confirmPrice);
    document.addEventListener('focusout', confirmPrice);

    document.addEventListener('submit', event => {
        const form = event.target.matches('form[data-live]') ? event.target : null;
        if (!form) return;
        event.preventDefault();
        clearTimeout(timer);
        form.querySelectorAll('#shop-min, #shop-max').forEach(formatPrice);
        if (!validatePriceRange(form, true)) return;
        refresh(urlFor(form), form.dataset.live, false);
    });

    // Filter chips (for example the role chips on the Users page) update the same list
    document.addEventListener('click', e => {
        const link = e.target.closest('a[data-live-link]');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        clearTimeout(timer);
        refresh(link.href, link.dataset.liveLink, link.hasAttribute('data-scroll'));
        const form = document.querySelector('form[data-live]');
        if (form && form.elements.role) form.elements.role.value = new URL(link.href).searchParams.get('role') || '';
    });
})();

// ---------- Control-panel menu: the highlight slides to the page you pick, and the page swaps in without a reload ----------
(function () {
    const nav = document.querySelector('.side-nav');
    if (!nav) return;
    nav.classList.add('has-indicator');

    function place(animate) {
        const current = nav.querySelector('a[aria-current="page"]');
        if (!current) return;
        if (!animate) nav.classList.add('no-anim');
        nav.style.setProperty('--ind-x', current.offsetLeft + 'px');
        nav.style.setProperty('--ind-y', current.offsetTop + 'px');
        nav.style.setProperty('--ind-w', current.offsetWidth + 'px');
        nav.style.setProperty('--ind-h', current.offsetHeight + 'px');
        if (!animate) { void nav.offsetWidth; nav.classList.remove('no-anim'); }
    }

    function activate(href) {
        const links = [...nav.querySelectorAll('a')];
        links.forEach(a => a.removeAttribute('aria-current'));
        const target = links.find(a => a.href === href);
        if (target) target.setAttribute('aria-current', 'page');
        place(true);
    }

    place(false);
    window.addEventListener('resize', () => place(false));
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => place(false));

    let token = 0;
    async function load(url, push) {
        const mine = ++token;
        const main = document.querySelector('.console-main');
        main.classList.add('is-loading');
        try {
            const res = await fetch(url, { credentials: 'same-origin' });
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector('.console-main');
            if (!res.ok || !fresh || !doc.querySelector('.side-nav')) throw new Error('not a panel page');
            if (mine !== token) return;
            main.innerHTML = fresh.innerHTML;
            const currentBack = document.querySelector('.page-navigation');
            const freshBack = doc.querySelector('.page-navigation');
            if (currentBack && freshBack) currentBack.replaceWith(freshBack);
            else if (currentBack) currentBack.remove();
            else if (freshBack) document.getElementById('main').prepend(freshBack);
            enhanceFormAccessibility(main);
            document.title = doc.title;
            if (push) history.pushState(null, '', url);
            window.scrollTo(0, 0);
            main.classList.remove('is-loading');
            const heading = main.querySelector('h1');
            if (heading) { heading.tabIndex = -1; heading.focus({ preventScroll: true }); }
        } catch (err) {
            window.location.href = url;          // not a panel page (or something failed): do a normal page load
        }
    }

    nav.addEventListener('click', e => {
        const link = e.target.closest('a');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        if (link.href === window.location.href) return;
        activate(link.href);
        load(link.href, true);
    });

    window.addEventListener('popstate', () => {
        activate(window.location.href);
        load(window.location.href, false);
    });
})();

(function () {
    const form = document.querySelector('[data-cart-form]');
    if (!form) return;
    const status = form.querySelector('[data-cart-status]');
    const retry = form.querySelector('[data-cart-retry]');
    status.hidden = false;
    const key = form.dataset.draftKey;
    const inputs = () => [...form.querySelectorAll('.qty-input')];
    let baseline = Object.fromEntries(inputs().map(input => [input.name, input.value]));
    let revision = form.dataset.draftVersion + JSON.stringify(baseline);
    let timer = null;
    let saving = false;
    let unconfirmed = false;
    let queued = false;
    let checkoutRequested = false;
    let removals = [];
    const currency = value => 'RM ' + value.toFixed(2);
    const dirty = () => inputs().some(input => input.value !== baseline[input.name]);

    function storeDraft() {
        const quantities = Object.fromEntries(inputs().map(input => [input.name, input.value]));
        try {
            if (dirty()) sessionStorage.setItem(key, JSON.stringify({ revision, quantities }));
            else sessionStorage.removeItem(key);
        } catch (error) {}
    }

    function preview() {
        if (!form.checkValidity()) return;
        let subtotal = 0;
        inputs().forEach(input => {
            const quantity = Number(input.value);
            const line = quantity * Number(input.dataset.price);
            subtotal += line;
            input.closest('[data-cart-item]').querySelector('[data-line-total]').textContent = currency(line);
        });
        const deliveryOutput = document.querySelector('[data-cart-delivery]');
        const delivery = subtotal > 0 && subtotal < Number(deliveryOutput.dataset.freeFrom) ? Number(deliveryOutput.dataset.fee) : 0;
        document.querySelector('[data-cart-subtotal]').textContent = currency(subtotal);
        deliveryOutput.textContent = delivery ? currency(delivery) : 'Free';
        document.querySelector('[data-cart-total]').textContent = currency(subtotal + delivery);
        const freeHint = document.querySelector('[data-cart-free-hint]');
        freeHint.hidden = subtotal >= Number(deliveryOutput.dataset.freeFrom);
        freeHint.textContent = 'Spend ' + currency(Math.max(0, Number(deliveryOutput.dataset.freeFrom) - subtotal)) + ' more for free delivery.';
    }

    async function save() {
        clearTimeout(timer);
        if (!form.isConnected) return;
        if (saving) { queued = true; return; }
        inputs().forEach(validateQuantity);
        if (!removals.length && !form.reportValidity()) {
            status.textContent = inputs().map(validateQuantity).find(Boolean) || 'Check the highlighted quantity before saving.';
            checkoutRequested = false;
            return;
        }
        if (!dirty() && !unconfirmed && !removals.length && !checkoutRequested) {
            status.textContent = 'All changes saved.';
            return;
        }

        const data = new FormData(form);
        const snapshot = Object.fromEntries(inputs().map(input => [input.name, input.value]));
        const remove = removals[0];
        const checkout = checkoutRequested && !removals.length;
        if (remove) data.set('remove', remove);
        if (checkout) data.set('intent', 'checkout');
        inputs().filter(input => !input.validity.valid).forEach(input => data.delete(input.name));
        const locked = checkout ? [...form.querySelectorAll('.qty-input, button[name="remove"]'), document.querySelector('[form="cart-form"][name="intent"]')] : [];
        locked.filter(Boolean).forEach(control => { control.disabled = true; });
        saving = true;
        unconfirmed = true;
        queued = false;
        retry.hidden = true;
        status.textContent = checkout ? 'Saving your cart before checkout…' : 'Saving changes…';
        form.setAttribute('aria-busy', 'true');
        let succeeded = false;
        try {
            const result = await submitCartRequest(form, data);
            baseline = {};
            const itemIds = new Set(result.items.map(item => String(item.id)));
            form.querySelectorAll('[data-cart-item]').forEach(row => {
                if (!itemIds.has(row.dataset.productId)) row.remove();
            });
            result.items.forEach(item => {
                const row = form.querySelector('[data-product-id="' + item.id + '"]');
                if (!row) return;
                const input = row.querySelector('.qty-input');
                baseline[input.name] = String(item.qty);
                if (input.value === snapshot[input.name]) input.value = item.qty;
                input.max = item.max;
                input.dataset.price = item.price;
                validateQuantity(input);
                row.querySelector('[data-unit-price]').textContent = currency(item.price);
                row.querySelector('[data-line-total]').textContent = currency(item.line);
            });
            revision = result.revision + JSON.stringify(baseline);
            form.dataset.draftVersion = result.revision;
            unconfirmed = false;
            removals = removals.filter(id => id !== remove && itemIds.has(id));
            updateCartBadge(result.count);
            const count = result.items.length;
            document.querySelector('[data-cart-description]').textContent = count
                ? count + (count === 1 ? ' item in your cart.' : ' items in your cart.')
                : 'Nothing here yet.';
            if (!count) {
                document.querySelector('[data-cart-empty]').hidden = false;
                document.querySelector('[data-cart-content]').remove();
                try { sessionStorage.removeItem(key); } catch (error) {}
                showCartFeedback(result.type === 'error' ? result.message : 'Your cart is empty.', result.type);
                return;
            }
            document.querySelector('[data-cart-subtotal]').textContent = currency(result.subtotal);
            document.querySelector('[data-cart-delivery]').textContent = result.delivery ? currency(result.delivery) : 'Free';
            document.querySelector('[data-cart-total]').textContent = currency(result.total);
            storeDraft();
            preview();
            status.textContent = result.message;
            if (result.type === 'error') showCartFeedback(result.message, 'error');
            succeeded = true;
            if (checkout) {
                checkoutRequested = false;
                if (result.checkout) window.location.assign(result.checkout);
            }
        } catch (error) {
            checkoutRequested = false;
            status.textContent = error.name === 'AbortError' || error instanceof TypeError
                ? 'Changes could not be confirmed. Retry saving before continuing.'
                : error.message;
            retry.hidden = false;
            form.querySelectorAll('button[name="remove"]').forEach(button => { button.disabled = false; });
            storeDraft();
        } finally {
            saving = false;
            form.removeAttribute('aria-busy');
            locked.filter(Boolean).forEach(control => { control.disabled = false; });
            if (succeeded && form.isConnected && (queued || dirty() || removals.length || checkoutRequested)) save();
        }
    }

    try {
        const draft = JSON.parse(sessionStorage.getItem(key) || '{}');
        if (draft.revision === revision && draft.quantities) inputs().forEach(input => {
            if (Object.prototype.hasOwnProperty.call(draft.quantities, input.name)) input.value = String(draft.quantities[input.name]);
        });
    } catch (error) {}
    inputs().forEach(validateQuantity);
    form.addEventListener('input', event => {
        if (!event.target.matches('.qty-input')) return;
        validateQuantity(event.target);
        storeDraft();
        preview();
        clearTimeout(timer);
        retry.hidden = true;
        status.textContent = form.checkValidity()
            ? 'Changes will save automatically…'
            : inputs().map(validateQuantity).find(Boolean);
        if (form.checkValidity()) timer = setTimeout(save, 400);
    });
    form.addEventListener('change', event => {
        if (!event.target.matches('.qty-input')) return;
        validateQuantity(event.target);
        if (form.checkValidity()) save();
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const button = event.submitter;
        if (button?.name === 'remove') {
            if (!removals.includes(button.value)) removals.push(button.value);
            button.disabled = true;
        }
        if (button?.name === 'intent' && button.value === 'checkout') checkoutRequested = true;
        save();
    });
    retry.addEventListener('click', save);
    preview();
    if (dirty()) save();
})();

document.querySelectorAll('.product-gallery').forEach(gallery => {
    const main = gallery.querySelector('[data-gallery-main]');
    gallery.querySelectorAll('[data-gallery-photo]').forEach(link => {
        link.addEventListener('click', event => {
            const image = main?.querySelector('img');
            if (!image) return;
            event.preventDefault();
            image.src = link.href;
            image.alt = link.querySelector('img')?.alt || '';
            gallery.querySelectorAll('[data-gallery-photo]').forEach(item => item.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'true');
        });
    });
});
