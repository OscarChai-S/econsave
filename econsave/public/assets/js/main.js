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
    const filters = document.getElementById('shop-filters');
    let sizing = false;
    function measure() {
        sizing = false;
        document.documentElement.style.setProperty('--site-header-height', header.offsetHeight + 'px');
        if (filters) {
            const top = Math.max(header.offsetHeight + 16, filters.getBoundingClientRect().top);
            filters.style.setProperty('--shop-filter-available-height', Math.max(160, window.innerHeight - top - 16) + 'px');
        }
    }
    measure();
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(header);
    window.addEventListener('resize', measure);
    if (filters) window.addEventListener('scroll', () => {
        if (!sizing) { sizing = true; requestAnimationFrame(measure); }
    }, { passive: true });

    const home = document.getElementById('home');
    const categories = document.getElementById('categories');
    const nav = document.getElementById('nav');
    if (!home || !categories || !nav) return;
    const links = [...nav.querySelectorAll('[data-home-section]')];
    let destination = null;
    let scheduled = false;

    function activate(section) {
        links.forEach(link => {
            if (link.dataset.homeSection === section) link.setAttribute('aria-current', section === 'home' ? 'page' : 'location');
            else link.removeAttribute('aria-current');
        });
    }

    function sectionTop(section) {
        return section === 'home' ? 0 : window.scrollY + categories.getBoundingClientRect().top - header.offsetHeight;
    }

    function update() {
        scheduled = false;
        if (destination && Math.abs(window.scrollY - sectionTop(destination)) > 2) return;
        destination = null;
        const bounds = categories.getBoundingClientRect();
        activate(bounds.top <= header.offsetHeight + 2 && bounds.bottom > header.offsetHeight + 2 ? 'categories' : 'home');
    }

    function navigate(section) {
        destination = section;
        activate(section);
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
        const homeUrl = new URL(links[0].href);
        if (url.origin !== homeUrl.origin || url.pathname.replace(/\/$/, '') !== homeUrl.pathname.replace(/\/$/, '') || url.search) return;
        if (url.hash && url.hash !== '#home' && url.hash !== '#categories') return;
        event.preventDefault();
        if (url.href !== location.href) history.pushState(null, '', url.href);
        navigate(url.hash === '#categories' ? 'categories' : 'home');
    });
    window.addEventListener('scroll', () => {
        if (!scheduled) {
            scheduled = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });
    window.addEventListener('scrollend', () => { destination = null; update(); });
    window.addEventListener('wheel', () => { destination = null; }, { passive: true });
    window.addEventListener('touchstart', () => { destination = null; }, { passive: true });
    window.addEventListener('keydown', event => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(event.key)) destination = null;
    });
    window.addEventListener('popstate', () => navigate(location.hash === '#categories' ? 'categories' : 'home'));
    window.addEventListener('hashchange', () => navigate(location.hash === '#categories' ? 'categories' : 'home'));
    activate(location.hash === '#categories' ? 'categories' : 'home');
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
        badge.textContent = count;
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

document.addEventListener('submit', async event => {
    const form = event.target.closest('[data-cart-add]');
    if (!form) return;
    event.preventDefault();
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

// ---------- Settings pop-up (gear icon) ----------
(function () {
    const btn = document.getElementById('user-menu-btn');
    const panel = document.getElementById('user-menu-panel');
    if (!btn || !panel) return;
    function setOpen(open) {
        panel.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open);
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

    const isCustomer = form => !form.elements.account_type || form.elements.account_type.value !== 'vendor';

    const rules = {
        store_name: (v, form) => isCustomer(form) || /^[\p{L}\p{N}][\p{L}\p{N}\s&.'-]{1,59}$/u.test(v.trim())
            || 'Enter your store name (2 to 60 characters).',
        business_reg_no: (v, form) => isCustomer(form) || /^\d{12}$/.test(v.replace(/[\s-]/g, ''))
            || 'Enter your 12-digit SSM registration number.',
        full_name: v => /^\p{L}[\p{L}\s.'-]{1,59}$/u.test(v.trim()) || 'Enter your full name (2 to 60 letters).',
        email: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) || 'Enter a valid email address.',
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
        // Switching back to "Customer" clears any vendor-field errors
        form.querySelectorAll('input[name="account_type"]').forEach(r => r.addEventListener('change', () => {
            inputs.filter(i => i.name === 'store_name' || i.name === 'business_reg_no').forEach(i => check(form, i));
        }));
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
        timer = setTimeout(() => refresh(urlFor(form), form.dataset.live, false), 250);
    });

    document.addEventListener('submit', event => {
        const form = event.target.matches('form[data-live]') ? event.target : null;
        if (!form) return;
        event.preventDefault();
        clearTimeout(timer);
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
        if (!removals.length && !form.reportValidity()) {
            status.textContent = 'Enter a valid quantity before the cart can be saved.';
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
    form.addEventListener('input', event => {
        if (!event.target.matches('.qty-input')) return;
        storeDraft();
        preview();
        clearTimeout(timer);
        retry.hidden = true;
        status.textContent = form.checkValidity()
            ? 'Changes will save automatically…'
            : 'Enter a quantity between 1 and the available stock.';
        if (form.checkValidity()) timer = setTimeout(save, 400);
    });
    form.addEventListener('change', event => {
        if (event.target.matches('.qty-input') && form.checkValidity()) save();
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
