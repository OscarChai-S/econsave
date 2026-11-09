# Exact label lookup missed a currency input

- Date: 2026-11-06.
- Context: test the refined shop price filter with visible labels and decorative currency prefixes.
- Intended action: fill the minimum field with `getByLabel('Min price', { exact: true })`.
- Exact error: `Playwright selector deadline exceeded`; locator diagnostics reported `no_matches` and `matchCount: 0`.
- Impact: the first fill failed, so the remaining range and keyboard checks in that invocation did not execute.
- Evidence: a fresh DOM snapshot exposed `spinbutton "Min price"` and `spinbutton "Max price"`. Each HTML label also contains an `aria-hidden` currency prefix.
- Likely cause: exact label-text lookup includes the nested decorative prefix, while the input's accessible name excludes it.
- Recovery: use `getByRole('spinbutton', { name: 'Min price', exact: true })` and its maximum-field equivalent, based on the fresh accessibility snapshot. Decimal filtering, tab order and clearing then worked.
- Prevention: prefer accessible role/name locators for compound labels with decorative text. The existing explicit `for`/`id` relationships also provide stable, observed input selectors.
