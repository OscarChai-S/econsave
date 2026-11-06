# Price confirmation did not run when leaving a filled field

- Date: 2026-11-06.
- Context: verify confirmed price formatting and range validation in the local shop.
- Intended action: fill Min price with `5`, press Tab, and wait for the formatted `min=5.00` filter URL.
- Exact symptom: `Timed out waiting for URL .../shop?min=5.00 in tab 1.`
- Evidence: focus moved to Max price, but Min price still contained `5`, the URL remained the unfiltered shop, the product count stayed unchanged, and no script error was recorded. The versioned JavaScript URL was present.
- Impact: the change-only confirmation handler did not cover this fill-and-leave interaction.
- Cause: the connected browser interaction did not produce the expected `change` handler result. Whether this comes from synthetic fill behavior or browser event delivery is unconfirmed.
- Recovery: handle both `change` and `focusout`, tracking confirmed values to avoid duplicate requests and repeated popups when an unchanged invalid field loses focus.
- Prevention: verify the actual focus transition and value property when testing blur confirmation. Cover leaving a field explicitly rather than assuming it is equivalent to a `change` event.
- Verified result: entering `5` and pressing Tab formats it as `5.00` and updates the accepted filter. Invalid ranges entered through either bound open the popup and preserve previous results. Enter confirmation, correction through either bound, equal prices and clearing the range also pass.
