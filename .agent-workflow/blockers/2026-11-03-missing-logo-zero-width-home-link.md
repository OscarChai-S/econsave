# Missing logo leaves the brand home link without a click target

- Date: 2026-11-03.
- Context: return from the login page to the storefront while verifying navigation changes.
- Intended action: click the accessible link named `Econsave home`.
- Exact symptom: `Playwright selector deadline exceeded`; diagnostics found one visible, enabled anchor but the click did not complete.
- Confirmed cause: DOM measurement showed the anchor was 42 pixels high and 0 pixels wide. Its image had completed loading with `naturalWidth: 0`, consistent with the absent logo asset referenced by the existing template.
- Impact: the named brand link cannot be used for browser navigation until the logo is supplied; requested navigation and checkout changes remain testable.
- Recovery: clicked the separate visible `Home` navigation link successfully.
- Prevention: supply the expected logo asset or separately add an intentional visible brand fallback with a nonzero hit area. Prefer the existing text navigation for current verification.
