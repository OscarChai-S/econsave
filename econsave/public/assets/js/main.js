// ---------- Mobile menu ----------
(function () {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('nav');
    if (!toggle || !nav) return;
    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open);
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
            return (v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v))
                || 'Use at least 8 characters with an upper-case letter, a lower-case letter and a number.';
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
        try {
            const res = await fetch(url, { credentials: 'same-origin' });
            if (!res.ok) return;
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector(targetSelector);
            const old = document.querySelector(targetSelector);
            if (mine !== token || !fresh || !old) return;
            old.innerHTML = fresh.innerHTML;
            history.replaceState(null, '', url);
            if (scrollUp) old.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) { /* ignore: the form still works as a normal page */ }
    }

    document.addEventListener('input', e => {
        const form = e.target.closest('form[data-live]');
        if (!form) return;
        clearTimeout(timer);
        timer = setTimeout(() => refresh(urlFor(form), form.dataset.live, false), 250);
    });

    // Filter chips (for example the role chips on the Users page) update the same list
    document.addEventListener('click', e => {
        const link = e.target.closest('a[data-live-link]');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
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
            document.title = doc.title;
            if (push) history.pushState(null, '', url);
            window.scrollTo(0, 0);
            main.classList.remove('is-loading');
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
