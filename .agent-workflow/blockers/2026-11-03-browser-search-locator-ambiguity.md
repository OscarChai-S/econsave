# Browser search label matched multiple controls

- Date: 2026-11-03
- Status: resolved
- Context: verify the improved mobile shop's live search.
- Intended action: fill the filter panel's search input using its accessible label.

## Symptom and impact

The label lookup for “Search” was ambiguous because both a header search control and a filter search control were present. The action stopped before entering text.

## Cause, recovery and prevention

The page intentionally has two search entry points, and broad accessible-name matching does not identify which surface is intended. Inspected the current accessibility state and used an exact role/name locator for the filter searchbox. Entering “milk” then produced two matching products, updated the URL and header search value, and announced the result count. Use an exact role plus name or a locator scoped to the appropriate form when multiple search controls exist.

## Follow-up: consolidated search and category whitespace

- The storefront interaction update removes the duplicate shop search field. The header search is now associated with the product-filter form.
- During category verification, exact `getByLabel('🥛 Dairy & eggs 3')` produced `Playwright selector deadline exceeded` with `no_matches`, despite the category appearing in the accessibility snapshot. The label contains separate spans and incidental whitespace that does not match that literal string.
- No category selection occurred. Use a radio-role locator with the stable category name, or an index from the current accessibility snapshot, rather than an exact concatenation of emoji, label, and count.

## Follow-up: cart removal control

- Date: 2026-11-03.
- An exact button locator named `Remove` returned `No element matched selector` during cleanup of an isolated test cart.
- The full accessibility snapshot showed that the button's accessible name includes the product name, although its visible label is shorter.
- Recovery: used the complete accessible name from that snapshot, removed only the fixture item, and verified identical navigation geometry before and after.
- Use current accessible names for item-specific controls. When a suppressed snapshot advances diff state, request `disableDiffing: true` to obtain the full labels rather than guessing another locator.
