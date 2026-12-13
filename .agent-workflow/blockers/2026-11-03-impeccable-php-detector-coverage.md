# Impeccable directory detector omits PHP templates

## Mobile navigation alignment scan, November 10, 2026

- Context: verify a scoped responsive navigation padding and row-height correction.
- Symptom: the layout-only pre-edit scan returned `[]`; the full post-edit CSS scan reported the same four existing warnings for side accents, rounded accents, and layout transitions.
- Impact: a clean layout scan does not detect asymmetric padding from the responsive cascade, and unrelated stylesheet warnings prevent treating the full scan as a clean baseline.
- Recovery: kept the existing unrelated rules and verified live computed styles and geometry. Navigation highlights have balanced 14-pixel text insets, mobile rows are 44 pixels high, desktop rows align, and widths of 320, 390, 467, 860, 861, and 1280 pixels show no document overflow. Escape still closes the mobile menu.
- Prevention: combine source scanning with rendered geometry checks across both sides of the navigation breakpoint; distinguish existing findings from the scoped change.

## Delivery time selection removal, November 10, 2026

- The once-per-task scan of the changed checkout, order detail and support templates plus the shared JavaScript returned `[]` with exit code 0.
- JavaScript is supported; PHP templates remain outside the detector's coverage.
- Recovery: independently verified the five changed PHP files with `php -l` and used isolated rendered HTTP checks for date-only checkout, date validation, address-change continuation and saved order dates.
- Prevention: keep detector output scoped to supported JavaScript and use PHP syntax and rendered-page assertions for templates.

## Admin navigation and support filter recurrence, November 10, 2026

- Context: scan the changed admin/vendor/header/support templates, shared stylesheet and navigation JavaScript.
- Symptom: the detector exits 1 with the same four existing stylesheet warnings: side accent, rounded top accent and two layout transitions. PHP templates still have no detector coverage.
- Impact: this scan cannot independently validate the PHP controls or provide a clean stylesheet baseline.
- Recovery: all eleven changed PHP files pass `php -l`; JavaScript syntax checks pass. Use isolated HTTP acceptance checks and browser inspection for selling authorization, navigation and support filtering. Preserve the existing unrelated CSS.
- Verified outcome: all 246 basic/account acceptance checks and 19 stylesheet encoding checks passed. Desktop and 390-pixel browser checks confirmed working filters, admin navigation removal and no horizontal document overflow.
- Prevention: distinguish pre-existing detector warnings from new rules, and pair mechanical scans with rendered PHP checks.

## Browser-comment cleanup verification

- Date: 2026-11-10.
- Context: run the required mechanical scan over changed authentication, favorites, preferences, and navigation files.
- Symptom: the scan returned `[]` with exit code 0; PHP targets remain outside supported scanner coverage.
- Impact: the clean scan validates only the supported application JavaScript target.
- Recovery: independently checked all six changed PHP files with `php -l`, verified rendered routes through HTTP assertions, and inspected the affected screens and native validation popups in the browser at desktop and phone widths.
- Prevention: report supported-file coverage accurately and retain PHP syntax plus rendered-page verification.

## Customer features recurrence, November 10, 2026

- The final mechanical scan returned exit 1 with four warnings in existing shared CSS: a side accent, a rounded top accent and two layout-property transitions. These rules are outside the customer-feature edits; baseline source confirms the existing styling.
- Preserve those unrelated styles under the requested existing-design constraint. The tool also still omits PHP template analysis, so verify changed screens in the browser. Customer settings/reviews/moderation and seller/gallery controls were checked at phone/desktop widths.

- Date: 2026-11-03
- Status: confirmed limitation; manual screenshot/source assessment completed
- Context: Assessment B of a critique, targeting `econsave/app/views`.
- Intended action: run the bundled deterministic detector over the stable views directory.

## Exact observable symptom

`node <impeccable-skill>/scripts/detect.mjs --json econsave/app/views` returned `[]` with exit code 0. The directory contains 35 files, all with the `.php` extension.

## Cause and impact

The installed detector's `scripts/detector/node/file-system.mjs:13` defines `SCANNABLE_EXTENSIONS` as `.html`, `.htm`, `.css`, `.scss`, `.sass`, `.less`, `.jsx`, `.tsx`, `.js`, `.ts`, `.vue`, `.svelte`, and `.astro`. PHP is absent. `walkDir` at line 29 silently omits other extensions. The CLI directory path uses that walker at `scripts/detector/cli/main.mjs:350`.

The empty JSON therefore means zero eligible files were scanned; it is not evidence that the PHP templates pass the detector. There are no emitted rule names or finding locations to report.

## Troubleshooting and recovery

- Executed the exact requested directory scan once.
- Inspected the detector entry point, directory walker, and CLI call site to establish the coverage limit.
- Counted extensions in the target directory.
- Continued with read-only browser accessibility/DOM evidence, native screenshots, and read-only source corroboration.
- Did not rename templates, change the detector, alter application files, or fabricate supported-file scan results.
- The recovered technical report records the zero eligible-file count explicitly, and the combined critique does not describe the empty detector output as a pass.

## Prevention

Always record eligible-file count alongside zero-finding results. For PHP projects, explicitly state the directory scanner's coverage limitation and use rendered-page evidence. Add PHP parsing support in the detector only as a separately authorized tool-maintenance change.

## Implementation verification

Ran the detector once on the supported `style.css` and `main.js` targets after implementing the critique. It returned four warnings and exit code 1: a thick review-note side border, a thick dashboard-stat top border, authentication-panel height animation and sidebar-indicator width/height animation. These were incumbent CSS patterns. Removed the accent borders and layout-property transitions while preserving the theme and transform/fade behavior. Reviewed the focused patch against each emitted location; did not report an empty PHP scan as validation or repeatedly rerun the detector. PHP templates were instead checked through syntax validation, local HTTP acceptance checks, accessibility snapshots and native browser screenshots.

## Recurrence: revised account-system implementation

- Date: 2026-11-06.
- Ran the detector once against the supported stylesheet and application JavaScript after the account UI was implemented.
- It returned the same four categories of incumbent warnings (side accent border, rounded-element accent border, auth height animation and sidebar width/height animation) with exit code 1. These patterns were already present before this account task.
- The account patch adds wrapping rules and preserves the approved existing design; unrelated visual patterns were not replaced.
- PHP templates were reviewed through syntax checks, HTTP acceptance, source review and desktop/390-pixel browser observations. The detector's PHP coverage limitation is not presented as a clean UI scan.

## Storefront interaction verification

- Date: 2026-11-03.
- The once-per-task scan of the supported stylesheet and JavaScript again reports the same four incumbent patterns after the earlier visual rollback restored the original styling.
- These warnings occur in unrelated review notes, dashboard statistics, authentication panels, and control-panel navigation. They are outside the storefront comments and were preserved.
- Changed PHP templates pass the local PHP syntax checker; storefront behavior is verified separately through isolated HTTP sessions and live browser interaction.

## Cart and settings follow-up

- Date: 2026-11-03.
- The required supported-file scan reported the same four pre-existing warnings in unrelated review, dashboard, authentication-animation, and panel-navigation rules.
- The new cart width and menu changes emitted no additional findings. Those incumbent rules were retained within this scoped task.
- PHP template validation uses PHP syntax checks and rendered guest/customer/vendor/staff/admin menu checks rather than treating the detector's PHP omission as a pass.

## Compact cart badge verification

- Date: 2026-11-03.
- The supported CSS/JavaScript scan again reported the same four existing warnings: review-note border, dashboard-stat border, authentication height transition, and sidebar width/height transition. No warning targets the cart badge changes.
- The scoped layout scan returned no findings. These detector results do not establish PHP coverage; the header is checked separately with PHP syntax and rendering assertions, and the menu is inspected in the browser at phone, comment, and desktop widths.
- Keep unrelated incumbent visual patterns outside the scope of this narrow cart fix.

## Listed-issue implementation verification

- Date: 2026-11-06.
- The supported stylesheet/JavaScript detector again exited 1 with the same four incumbent warnings: review-note accent border, dashboard-stat accent border, authentication-panel height transition and sidebar-indicator width/height transition.
- None of the findings targets the new back navigation, brand fallback, quantity guidance, checkout summary or stock-adjustment controls.
- Retained those unrelated existing styles. PHP verification uses syntax checks, isolated HTTP regressions and rendered browser evidence; the detector's PHP coverage limitation remains unchanged.

## Header visibility and navigation animation verification

- Date: 2026-11-03.
- The once-per-task supported stylesheet scan returned the same four incumbent warnings in review notes, dashboard statistics, authentication-panel sizing, and control-panel indicator sizing.
- No finding targets the new storefront navigation highlight. Existing unrelated rules were preserved.
- The PHP header is verified separately with syntax validation and rendered session-role assertions; a stylesheet scan does not establish template coverage.

## Shop price-filter refinement

- Date: 2026-11-06.
- The scoped layout scan returned no findings. The full supported stylesheet scan returned the same four existing warnings for review-note and dashboard-stat borders, authentication-panel height animation, and control-panel indicator sizing.
- None of these findings target the price-filter rules. They remain outside this narrow change.
- PHP templates are validated independently with PHP syntax checks and rendered browser evidence; the detector's lack of PHP coverage is not interpreted as a pass.

## Price confirmation and validation follow-up

- Date: 2026-11-06.
- The supported CSS/JavaScript scan again returned the same four incumbent border and layout-animation warnings. No finding targets the confirmed-price handlers or invalid-price border.
- Independently validated PHP syntax, seven HTTP price-range scenarios and browser confirmation, popup, correction, equal-bound, reset and phone-layout behavior.

## Favorites implementation

- Date: 2026-11-06.
- The supported stylesheet/JavaScript scan returned the same four incumbent warnings for review-note and dashboard-stat borders, authentication-panel height animation, and control-panel indicator sizing.
- No finding targets the new Favorites selectors or heart handlers. The unrelated existing patterns were retained.
- Favorites PHP templates are checked independently with syntax validation, isolated HTTP/database tests and desktop/mobile browser inspection.

## Sort dropdown refinement

- Date: 2026-11-06.
- The once-per-task supported CSS/JavaScript scan returned the same four existing border and layout-animation warnings. No finding targets the new sort trigger, option menu or keyboard handlers.
- PHP syntax and JavaScript syntax checks pass. Browser checks verify all sort directions, keyboard selection, type-ahead, Escape/Tab/outside-click dismissal, reset synchronization and narrow/wide layouts. HTTP checks verify all four native fallback states; menu text contrast passes across the eight theme definitions.

## Combined account and settings control

- Date: 2026-11-06.
- The once-per-task stylesheet/JavaScript scan returned the same four incumbent warnings in review-note and dashboard-stat borders, authentication height animation and sidebar sizing transitions.
- No finding targets the combined account control, Settings menu heading, shared role palette or gear rotation.
- Retained these unrelated styles. The PHP header is checked independently with syntax validation and actual template rendering for guests and all four authenticated roles, including escaped long names. Browser verification covers the independent mobile account control and the existing rotation.
