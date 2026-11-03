# Impeccable directory detector omits PHP templates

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

## Storefront interaction verification

- Date: 2026-11-03.
- The once-per-task scan of the supported stylesheet and JavaScript again reports the same four incumbent patterns after the earlier visual rollback restored the original styling.
- These warnings occur in unrelated review notes, dashboard statistics, authentication panels, and control-panel navigation. They are outside the storefront comments and were preserved.
- Changed PHP templates pass the local PHP syntax checker; storefront behavior is verified separately through isolated HTTP sessions and live browser interaction.
