# Keyboard actions need a focusable browser target

- Date: 2026-11-03.
- Context: verify that an order summary scrolls with the document instead of overlapping later cards.
- Intended action: send `PageDown` through the visible Summary heading.
- Exact symptom: `Playwright selector deadline exceeded` with `locator.press failed`; diagnostics found one visible `h2`.
- Cause: the heading is not a focusable keyboard target.
- Impact: the scroll assertion did not run in the failed call; previously saved calendar evidence remained intact.
- Recovery: sent `PageDown` to the existing focusable settings button, then measured document scroll and summary bounds.
- Result: the document moved 560 pixels, the summary moved by the same amount, and its bottom remained aligned with the next card's top.
- Prevention: direct keyboard scrolling through a focusable control or a documented page-input API. Finding visible text does not guarantee that it can receive keyboard focus.
