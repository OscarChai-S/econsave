# Missing logo leaves the brand home link without a click target

- Date: 2026-11-03.
- Context: return from the login page to the storefront while verifying navigation changes.
- Intended action: click the accessible link named `Econsave home`.
- Exact symptom: `Playwright selector deadline exceeded`; diagnostics found one visible, enabled anchor but the click did not complete.
- Confirmed cause: DOM measurement showed the anchor was 42 pixels high and 0 pixels wide. Its image had completed loading with `naturalWidth: 0`, consistent with the absent logo asset referenced by the existing template.
- Impact: the named brand link cannot be used for browser navigation until the logo is supplied; requested navigation and checkout changes remain testable.
- Recovery: clicked the separate visible `Home` navigation link successfully.
- Prevention: supply the expected logo asset or separately add an intentional visible brand fallback with a nonzero hit area. Prefer the existing text navigation for current verification.

## Acceptance expectation after the logo was supplied

- Date: 2026-11-10.
- Context: rerun the basic-module acceptance harness before creating a new feature PR.
- Exact failure: `customer has a visible brand fallback and explicit back navigation` failed because its assertion required `class="brand-name"` even when a valid logo file existed.
- Evidence: the pulled default branch adds `public/assets/images/logo.png`. The existing header intentionally renders that image with `alt="Econsave"` when the file exists, and renders the text fallback only when it is absent.
- Recovery: preserve the supplied image and conditional header behavior. Update the assertion to require the correct image markup when the asset exists, or the exact text fallback otherwise, while retaining the back-navigation check.
- Verified result: the complete basic/account suite passed all 209 checks after updating the expectation.
- Prevention: acceptance checks for optional assets should verify the applicable rendered branch rather than require the historical missing-asset fallback unconditionally.
