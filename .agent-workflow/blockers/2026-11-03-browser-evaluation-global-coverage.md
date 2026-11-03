# Read-only browser evaluation does not expose every browser global

- Date: 2026-11-03.
- Context: verify that storefront interactions update the existing document without a reload.
- Intended action: compare `performance.timeOrigin` before and after an interaction through the browser's read-only evaluation API.
- Exact error: `TypeError: Cannot read properties of undefined (reading 'timeOrigin')`.
- Impact: that navigation-timing assertion was unavailable. The subsequent actions in the same tool invocation did not run.
- Cause: the evaluation environment exposes a restricted browser scope; the `performance` global is absent.
- Recovery: used supported DOM evidence (focus remaining in the search input, live result replacement, current URL, navigation highlights, and scroll positions), plus isolated HTTP checks confirming JSON responses with no redirects.
- Prevention: keep browser evaluation focused on documented DOM inspection. Do not assume full browser JavaScript globals or install page instrumentation to bypass the read-only scope.

## Recurrence: Cart highlight spacing measurement

- Date: 2026-11-03.
- Computing numeric padding inside the read-only browser evaluation returned `TypeError: parseFloat is not a function`.
- The preceding reload and Cart navigation succeeded; only the measurement expression failed, so those actions were not repeated.
- Recovery: returned raw DOM measurements and computed-style strings, then parsed the pixel values in the outer JavaScript session. Confirmed that the highlight excludes 18 pixels of badge space and has balanced 14-pixel padding.
- Prevention: perform numeric conversion and other calculations outside the restricted page scope; use page evaluation only to collect supported DOM evidence.
