# Browser link locator assumed a relative href

- Date: 2026-11-10.
- Context: open an existing vendor product editor for a read-only layout check.
- Intended action: click the observed product edit link using an exact relative `href` selector.
- Error: `Playwright selector deadline exceeded`; locator diagnostics reported `kind: no_matches` and `matchCount: 0`.
- Cause: the rendered anchor's `href` attribute includes the full local origin and application base URL, while the selector matched only the relative application path.
- Troubleshooting: refreshed the accessibility state and read the existing Edit link's `href` attribute. The page had not changed, and the attribute was absolute.
- Recovery: use the visible Edit link's semantic locator, selecting the product already identified in the page state.
- Prevention: do not infer the literal `href` attribute from a browser's displayed URL. Prefer semantic link locators, or inspect the attribute before constructing an exact selector.
