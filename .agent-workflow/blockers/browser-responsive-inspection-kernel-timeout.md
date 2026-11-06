# Browser automation timed out during responsive inspection

- Date: 2026-11-03
- Context: an independent design assessment had successfully inspected home, shop, product, empty cart, login, and registration in its own Chrome tab. It then attempted shop navigation, a temporary 390 by 844 viewport, and an accessibility/screenshot observation.
- Exact error: `js execution timed out; kernel reset, rerun your request`
- Impact: the responsive observation returned no usable evidence and discarded the JavaScript handles. Whether the viewport change completed is unknown.
- Recovery attempt: the required fresh initialization call, `await cua.getState();`, also timed out with the same error after approximately 30 seconds.
- Cause: unknown; no evidence distinguishes extension responsiveness, viewport application, or a runtime issue.
- Workaround: finish the design assessment from the already observed desktop screens and verified source. The parent assigned mobile technical evidence to the separate assessment, so further responsive browsing is unnecessary here.
- Remaining limitation: resetting any temporary viewport override and confirming tab cleanup were not possible through the unresponsive tool at the time of reporting. Browser-owned ephemeral tabs normally close at turn end, but cleanup is not verified.
- Prevention: split navigation, viewport mutation, and observation into separate calls to localize failures. Avoid repeated initialization attempts after the same timeout; preserve successful observations and hand off the bounded limitation.
- No application data, account, order, or server state was changed.

## Recovery after continuation

The parent successfully obtained a fresh browser inventory on November 3, 2026. Browser IDs had changed relative to the earlier inventory, so the current inventory was used to identify the remaining critique-owned tab.

The documented browser `viewport.reset()` operation completed successfully, and the remaining critique tab was closed. The parent overview tab had already been closed. Saved desktop/mobile screenshots from the technical assessment were retained as review evidence.

## Recurrence: listed-issue implementation audit

- Date: 2026-11-06.
- Intended action: open the local storefront in a new in-app browser tab.
- Exact symptom: `js execution timed out; kernel reset, rerun your request` after approximately 30 seconds.
- Recovery: a fresh `cua.getState()` returned the browser inventory. It also emitted `Timed out waiting for Statsig values.` diagnostics.
- A binding to an existing Chrome shop tab returned usable accessibility state despite another Statsig timeout diagnostic. A subsequent read-only DOM measurement succeeded.
- Verified evidence: the text Home link is present; the logo image is not loaded and its enclosing home link measures zero pixels wide.
- Cause: the in-app tab initialization failure is unconfirmed; the Statsig diagnostic indicates browser-service configuration readiness delays, not an application failure.
- Prevention: preserve source and HTTP evidence independently; after one initialization failure, refresh the inventory and use an available browser binding. Treat a returned state as usable only after a focused observation succeeds.

## Recurrence during shop price-filter refinement

- Date: 2026-11-06.
- Intended action: bind the existing in-app shop tab by its known URL and browser type before inspecting a small price-filter improvement.
- Exact error: `js execution timed out; kernel reset, rerun your request`.
- Impact: the initial binding returned no page state and discarded its JavaScript handles.
- Recovery: a fresh `await cua.getState();` with a 60-second execution budget returned the browser inventory. Binding the existing tab with the exact current browser and tab IDs then succeeded and returned its accessibility state.
- Additional symptom: inventory and binding emitted `Timed out waiting for Statsig values` diagnostics even though usable inventory and page state were returned. The relationship to the first timeout is unconfirmed.
- Prevention: after a binding timeout, refresh the inventory once and use its actual IDs. Inspect returned usable state before treating ancillary SDK initialization diagnostics as a complete browser failure.
