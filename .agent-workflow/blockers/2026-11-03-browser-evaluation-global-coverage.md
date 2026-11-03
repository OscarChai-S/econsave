# Read-only browser evaluation does not expose every browser global

- Date: 2026-11-03.
- Context: verify that storefront interactions update the existing document without a reload.
- Intended action: compare `performance.timeOrigin` before and after an interaction through the browser's read-only evaluation API.
- Exact error: `TypeError: Cannot read properties of undefined (reading 'timeOrigin')`.
- Impact: that navigation-timing assertion was unavailable. The subsequent actions in the same tool invocation did not run.
- Cause: the evaluation environment exposes a restricted browser scope; the `performance` global is absent.
- Recovery: used supported DOM evidence (focus remaining in the search input, live result replacement, current URL, navigation highlights, and scroll positions), plus isolated HTTP checks confirming JSON responses with no redirects.
- Prevention: keep browser evaluation focused on documented DOM inspection. Do not assume full browser JavaScript globals or install page instrumentation to bypass the read-only scope.
