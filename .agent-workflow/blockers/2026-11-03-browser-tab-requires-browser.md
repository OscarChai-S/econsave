# Binding an existing browser tab requires a browser ID

## Recurrence: mobile navigation alignment

- Date: 2026-11-10.
- Context: bind the storefront tab from a browser comment before checking mobile alignment.
- Exact error: `getTab({ url }) requires an explicit browser.`
- Impact: initial binding failed before any page inspection or mutation.
- Recovery: refresh browser inventory and bind the existing tab with its explicit tab and browser IDs.
- Result: the storefront became available for responsive checks.
- Prevention: consult this incident before binding an existing tab and always supply the browser option.

## Recurrence: authentication interface cleanup

- Date: 2026-11-10.
- Context: bind the ambient local storefront tab before visually checking browser-comment changes.
- Exact error: `getTab({ url }) requires an explicit browser.`
- Impact: initial binding failed without changing the page.
- Recovery: use the known in-app browser ID explicitly when binding the URL.
- Prevention: pass browser options on every existing-tab binding, including the first call.

- Date: 2026-11-03.
- Context: inspect the existing local storefront cart before implementing browser comments.
- Intended action: bind the tab by its known URL using `cua.getTab({ url })`.
- Exact error: `getTab({ url }) requires an explicit browser.`
- Impact: the first tab binding failed; no page content or application data changed.
- Cause: the tab API requires a selected browser even when the URL uniquely identifies the desired tab.
- Recovery: selected the browser with `cua.getBrowser({ url })`, then passed its returned `browserId` in the options to `cua.getTab`.
- Result: the existing tab and its accessibility state became available.
- Prevention: use `getBrowser({ url })` when the browser is unknown, then bind the URL with explicit browser options; reuse both handles throughout the task.

## Recurrence: compact cart badge verification

- Date: 2026-11-03.
- The documented URL-only binding again returned `getTab({ url }) requires an explicit browser.`
- Recovery: called `cua.getState()`, selected the current in-app browser and its existing tab by their returned IDs, and passed both IDs explicitly to `cua.getTab`.
- Result: measured the selected cart link in the actual 690 × 715 viewport. Avoid relying on a URL-only binding even when the wrapper instructions show it as a valid entry point.
