# Design detector skips PHP templates

## Vendor navigation and listing cleanup

- Date: 2026-11-10.
- The required detector was run over the changed PHP views and the supported shared stylesheet. Its PHP coverage limitation still applies; the stylesheet returned four existing warnings for accent borders and layout-property animations outside this task's edits.
- Recovery and result: PHP syntax checks passed. Live browser checks confirmed the requested removals on the vendor dashboard, products page, new listing, and product editor. The new-listing page had no document overflow at 1531- and 390-pixel viewport widths, all phone form controls fit, and editing retained its current-photo panel.
- Prevention: keep PHP lint and live route/layout checks alongside this detector; do not interpret skipped templates or unrelated stylesheet warnings as evidence about the requested changes.

- Context: Run the Impeccable layout detector after reviewing Econsave's rendered layouts.
- Intended action: Scan `econsave/app/views` for layout issues.
- Symptom: `node <skill>/scripts/detect.mjs --json --scope layout econsave/app/views` exited successfully with `[]`, despite independently observed visual alignment issues.
- Cause: The detector's `SCANNABLE_EXTENSIONS` list includes HTML, CSS, JavaScript, TypeScript, and several frontend component formats, but excludes `.php`. The directory scan therefore does not assess these PHP templates.
- Impact: An empty result cannot establish that the templates are free of layout issues.
- Recovery: Inspect rendered pages and their DOM geometry in the browser, compare the served CSS with repository CSS, and run the detector directly on the supported shared stylesheet.
- Result: The direct stylesheet scan also exited successfully with `[]`. The live stylesheet matched the repository file. Rendered measurements independently established the alignment findings, so the empty static scan was reported with its coverage limits.
- Prevention: Check supported extensions before interpreting an empty scan. For this PHP project, use rendered evidence as the primary check and document the static scan's limited coverage.

## Public vendor application verification

- Scanning the seven changed PHP templates again returned `[]`; the known extension limitation still applies.
- Recovery: checked the real signed-out page in desktop and 390px mobile browser views, measured field bounds against viewport width, and ran independent HTTP/database checks for guest submission, private status and administrator review.
