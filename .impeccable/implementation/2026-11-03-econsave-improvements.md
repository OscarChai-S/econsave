# Econsave website improvements

**Later update, November 3, 2026:** the user requested a design rollback. The original homepage, category bubbles, header/footer, product imagery fallback, stylesheet, shop layout and cart table have been restored. The implementation details and screenshots below document the earlier version. Cart saving, checkout continuation, recovery, support and access-control changes remain in place.

**Help navigation correction:** the footer rollback accidentally removed the entry points to retained features. Restored Help and support, Accessibility preferences, Password recovery and signed-in My orders links using the original footer styling. The FAQ, help-request form and administrator inbox remain available.

Implemented November 3, 2026 using the Impeccable hardening and craft guidance. The existing green identity is preserved.

Source review: [Econsave design critique](../critique/2026-11-03T02-07-16Z__econsave-app-views.md). The original 22/40 score is the baseline review judgment; no unmeasured post-implementation score is claimed.

## Improvements proposed and implemented

| Review finding | Improvement | Implemented result |
| --- | --- | --- |
| P1: checkout could ignore quantity edits | Submit the current cart before advancing; show the save state and totals | Save and checkout submits the quantity form. The server limits quantities to stock and returns adjusted baskets for review. Browser totals update immediately, including the delivery threshold. Unsaved drafts survive reloads and are discarded when the saved basket revision changes. |
| P1: missing branding and prototype imagery | Restore recognizable branding and show truthful product evidence | Added a resilient Econsave wordmark, leaf mark and SVG favicon. Replaced the dummy scene and floating category bubbles with readable department navigation. Existing real uploads render with dimensions, alt text and lazy loading. Missing photos use a neutral, explicit fallback. |
| P1: insufficient product identification | Store supplier facts and display them where known | Added optional brand, origin, ingredients/allergens and storage fields to selling, storage and product detail. Changes follow listing-review rules, and staff can inspect the facts before approval. No facts or product photographs were fabricated. |
| P1: checkout intent lost during login/address handoffs | Preserve a safe destination and checkout draft | Login resumes checkout. Address creation/default selection retain the return path. Changing addresses saves the requested delivery window and payment selection. Password changes invalidate older authenticated sessions. |
| P1: delivery terms appear late and windows are static | Explain fees earlier and use dated future requests | Home, shop, product detail and help explain RM5 delivery below RM100 and free delivery from RM100. Checkout offers dated windows for the next three days, excludes windows within one hour of their start and requires a deliberate selection. Copy identifies the window as a request. |
| P2: filters and oversized cards delay mobile browsing | Collapse filters and reduce product-card space | Native filter disclosure, visible Apply filters action, applied-filter summaries, compact two-column mobile catalogue and smaller product-detail imagery. Replaced the cart's wide table with responsive item rows. Tablet navigation now collapses before labels become cramped. |
| P2: silent dynamic failures and weak form feedback | Explain loading, success and failure; preserve recovery paths | Busy state, result announcements, query synchronization, ten-second timeout, retry action and ordinary page fallback. Error messages are associated with inputs; server error summaries and first-invalid-field focus help recovery. Pagination and panel transitions manage focus. |
| P2: missing support and password recovery | Provide reachable help and a real recovery workflow | Added FAQs, a rate-limited help-request form and an admin-only support inbox. Added configurable email reset requests, hashed tokens, thirty-minute expiry, clean token URLs, single-use consumption and session invalidation. When email is unavailable, the interface explains the limitation and links to account help. |
| Minor: navigation, preferences and notices | Make location and preferences discoverable; retain important feedback | Active customer navigation, guest-accessible display preferences, footer help/recovery links, Escape/outside-click menu closing and persistent dismissible notices. Corrected guest-cart login copy. |
| Operational follow-up: vendor orders lack drill-down | Add a scoped detail destination and validate role boundaries | Vendor order numbers link to item details scoped to that vendor. Unrelated vendors receive 404; shipping details are excluded. Customer, vendor, staff and administrator routes were checked with temporary representative data. |

## Additional quality fixes

- Darkened the default button text while retaining the existing green background. Key text pairs and placeholder composites passed checks across eight palette groups; the lowest tested ratio was 4.89:1.
- Increased fallback-photo label size and focused search-placeholder contrast.
- Removed the four incumbent patterns flagged by the one supported-file detector pass: thick review-note side border, thick dashboard-stat top border, authentication-panel height transition and sidebar-indicator width/height transitions.
- Kept normal form submissions usable alongside JavaScript enhancements. No-JavaScript navigation also follows the updated tablet breakpoint.

## Validation completed

- PHP syntax passed for all 67 application files; Node syntax and `git diff --check` passed.
- Isolated HTTP/database checks covered guest cart operations, stock limits, saving edited quantities before checkout, login continuation, missing-address recovery, address handoffs, delivery/payment draft restoration and order quantity/stock consistency.
- Verified public routes, populated and empty vendor pages, staff routes and administrator routes. Confirmed vendor-scoped order access, unrelated-vendor denial, customer/staff/admin boundaries, support-inbox permissions and supplier-fact visibility in the review queue.
- Verified support-request persistence, reset token exchange to a clean URL, successful password update with matching whitespace preserved, single-use token rejection and invalidation of an earlier authenticated session. Mail was intentionally unconfigured during these checks.
- Native browser inspection covered 320px, 390px, 768px and 1440px widths. The checked storefront layouts had no horizontal page overflow. At 390px, the first catalogue row began approximately 558px from the top and used two columns with filters collapsed.
- Live search for “milk” returned two products, updated the URL and header search value, and announced the result count. Login validation associated messages with fields and focused the first invalid input. Escape closed the mobile menu and returned focus to its control. Guest preferences and help rendered.
- An isolated browser fixture exercised the actual shared JavaScript: a quantity change from one to ten at RM10 updated the total to RM100 and removed the delivery fee; reload restored the draft; a changed saved revision discarded it. A response without the expected results container displayed the previous results, retry button and ordinary page link.
- No console errors or warnings were captured in the checked browser path. Temporary test accounts, products, orders, support requests and reset tokens were cleaned up. Temporary verification files were removed. The viewport override was reset and the task's browser tab closed.

The Impeccable detector scanned the supported CSS/JavaScript targets once. Its directory walker excludes PHP, so this is not a template detector pass. Browser inspection, HTTP acceptance checks and PHP syntax validation supply separate evidence. Full screen-reader operation, all browser engines, every role's visual state and induced offline/timeout conditions were not exhaustively tested.

## Database and deployment

Applied these additive migrations to the local database without reimporting or replacing existing application data:

- `005_add_support_and_password_recovery.sql`
- `006_add_product_information.sql`

The fresh setup snapshot and database instructions include the same schema. Other installations need the missing migrations before running the updated code. Pre-upgrade sessions without a password fingerprint require a fresh login.

Apache and MySQL remain running for local review at `http://localhost/econsave/`. Existing unrelated database-helper and database-file organization changes were preserved. No commit or new branch was created.

## Operational dependencies

1. **Supplier assets and facts:** genuine product photos and verified product information still need to be supplied through Sell. The explicit missing-photo fallback remains until uploads exist.
2. **Reset email transport:** configure PHP mail plus `ECONSAVE_RESET_MAIL_ENABLED=1`, `ECONSAVE_MAIL_FROM` and `ECONSAVE_PUBLIC_URL`, then test a controlled mailbox. Use HTTPS outside localhost. End-to-end mail delivery has not been verified.
3. **Delivery capacity:** dated windows are requests with cutoffs. Guaranteed availability or coverage requires a real fulfilment-capacity integration.
4. **Support operation:** an administrator must monitor the inbox, contact requesters and verify identity before account-access assistance.

## Screenshots

![Updated desktop homepage](../implementation-assets/desktop-home.jpg)

![Updated mobile catalogue](../implementation-assets/mobile-shop-full.jpg)
