# Binding an existing browser tab requires a browser ID

- Date: 2026-11-03.
- Context: inspect the existing local storefront cart before implementing browser comments.
- Intended action: bind the tab by its known URL using `cua.getTab({ url })`.
- Exact error: `getTab({ url }) requires an explicit browser.`
- Impact: the first tab binding failed; no page content or application data changed.
- Cause: the tab API requires a selected browser even when the URL uniquely identifies the desired tab.
- Recovery: selected the browser with `cua.getBrowser({ url })`, then passed its returned `browserId` in the options to `cua.getTab`.
- Result: the existing tab and its accessibility state became available.
- Prevention: use `getBrowser({ url })` when the browser is unknown, then bind the URL with explicit browser options; reuse both handles throughout the task.
