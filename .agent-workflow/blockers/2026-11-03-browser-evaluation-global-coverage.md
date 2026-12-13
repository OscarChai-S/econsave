# Read-only browser evaluation does not expose every browser global

## Recurrence: mobile navigation alignment verification

- Date: 2026-11-10.
- Context: measure navigation padding and minimum link height in the responsive storefront.
- Exact error: `TypeError: parseFloat is not a function`.
- Impact: the numeric assertion failed inside the restricted evaluation scope; navigation and screenshot inspection still worked.
- Cause: numeric conversion helpers are unavailable in the read-only browser scope.
- Recovery: return raw computed-style strings and link rectangles, then parse and assert in the outer JavaScript session. This reproduced zero left padding against 14 pixels of effective right padding and link heights below 44 pixels.
- Prevention: keep browser evaluations limited to collecting DOM evidence and perform arithmetic in the outer session.

## Recurrence: native validation message inspection

- Date: 2026-11-10.
- Context: verify registration error popups after removing persistent helper text.
- Observable symptom: a read-only locator evaluation returned an empty `validationMessage` while the live accessibility tree showed the native email validation popup.
- Impact: the evaluated native property could not establish whether the popup was displayed.
- Likely cause: read-only DOM evaluation does not preserve every browser-managed form-validation property; the exact serialization behavior is unconfirmed.
- Recovery: used the live accessibility tree and screenshot as the authoritative evidence. Username, email, password, and confirmation popups appeared after invalid submissions; corrected fields cleared their invalid state.
- Prevention: verify browser-managed popups through live UI state, rather than relying solely on native validation properties in the restricted evaluation scope.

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
