# Existing cart content exceeds a phone viewport

- Date: 2026-11-03.
- Context: verify the shared header and account menu at a phone breakpoint after changing navigation selection styling.
- Observable symptom: at a 390-by-844 viewport override, the document reported a client width of 375 pixels and a scroll width of 575 pixels. The header menu remained visible and usable.
- Impact: the cart page cannot be described as free of horizontal overflow during this header verification.
- Likely cause: the existing cart table has `min-width: 560px`; its containing grid can retain the table's intrinsic width. The header changes do not modify table or grid sizing.
- Troubleshooting: checked the rendered menu and inspected the existing `.table`, `.table-wrap`, and layout rules.
- Remaining limitation: the cart content sizing is outside the requested menu-visibility and navigation-animation change and was preserved. The viewport override was reset after verification.
- Prevention: in a separately scoped cart-layout change, allow the grid's content column to shrink and keep the table's overflow inside its scroll wrapper. Check both root scroll width and the table wrapper at narrow widths.
