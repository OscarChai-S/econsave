# Design detector skips PHP templates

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
