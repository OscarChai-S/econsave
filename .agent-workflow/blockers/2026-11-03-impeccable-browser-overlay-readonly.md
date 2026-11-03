# Impeccable overlay unavailable through read-only browser evaluation

- Date: 2026-11-03
- Status: recovered using native screenshot and read-only DOM/source evidence
- Context: isolated Assessment B in a newly created Chrome tab.
- Intended action: browser detector visualization on local application pages.

## Exact observable limitation

The connected browser documentation states: `evaluate ... Evaluate JavaScript in a read-only page scope.` Locator evaluation is also explicitly read-only. The tab's advertised optional capability list contains only `pageAssets`; no mutable script-injection capability is exposed.

## Impact and cause

The overlay requires changing `document.title` and appending a script element before loading `detect.js`. Those operations are outside the documented browser capability. A running local website does not make the browser evaluation mutable.

## Recovery

- Read the documented API and advertised capabilities before attempting injection.
- Did not attempt a forbidden mutation preflight or script injection.
- Did not start an Impeccable live-overlay server.
- Used native browser screenshots, accessibility state, read-only DOM measurements, and implementation comparison instead.
- Kept all navigation in an assessment-owned new tab.

## Prevention

Check the connected browser's documented evaluation mode before starting overlay infrastructure. Treat overlay results as unavailable when mutation is unsupported; never describe the fallback screenshots as a detector overlay.
