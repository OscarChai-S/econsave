# Assessment A — independent design/UX review

Reviewed November 3, 2026. Target: `C:\Dev\web-based\econsave\app\views`. No detector output or other assessment was consulted. This is Assessment A only, not a combined Impeccable critique.

**Evidence:** **Live** means desktop screenshots plus accessibility state from a newly created Chrome tab: home, shop, laundry product detail, empty cart, login, and registration. **Source** means inspected PHP/CSS/JS, including checkout and vendor/staff/admin dashboards. **Untested:** authenticated rendering, submitted forms, populated-cart interactions, orders, payments, assistive-technology operation, and mobile behavior. No login, account change, basket mutation, order, or server startup occurred.

## Specificity and overall judgment

**Coherent grocery storefront; insufficiently specific purchase experience.** Forest green, pale green surfaces, friendly typography, rounded controls, and plain language create a calm visual system. RM prices, local product names, seller attribution, and grocery categories ground the domain. However, the missing visible wordmark, oversized placeholder illustration, and emoji merchandise make the experience feel like a grocery prototype. The environmental headline leads with a promise that product pages do not turn into inspectable evidence.

The biggest opportunity is to make shopping feel dependable: identify the exact goods, explain fulfilment earlier, and preserve decisions through cart and authentication. More decoration would contribute less.

## Nielsen scores

Scores run from 0 (absent/broken) to 4 (excellent); all ten apply to the transactional product. These are evidence-weighted judgments, not usability-test measurements.

| # | Heuristic | Score | Evidence |
|---|---|---:|---|
| 1 | Visibility of system status | 2 | **Live:** breadcrumbs, results count, stock text. **Source:** cart notices exist, but live filtering lacks loading/error announcements. |
| 2 | Match with real world | 3 | **Live:** RM, pack units, familiar categories, clear shopping verbs. **Source:** delivery choices use relative labels without concrete dates. |
| 3 | User control and freedom | 2 | **Live:** clear-filter link and cart escape. **Source:** pending-order cancellation exists; checkout intent is lost through login. |
| 4 | Consistency and standards | 3 | **Live:** common cards, buttons, spacing and typography. **Source:** customer navigation lacks active-page marking, unlike panel navigation. |
| 5 | Error prevention | 2 | **Source:** quantity constraints and stock checks help; unsaved cart edits and static delivery slots remain exposed. |
| 6 | Recognition rather than recall | 2 | **Live:** labels and breadcrumbs help; generic emoji cannot identify exact merchandise. **Source:** checkout interruptions require reconstructing context. |
| 7 | Flexibility and efficiency | 2 | **Live:** search, category browsing, price filtering and sorting offer useful paths. **Source:** manual cart saving and login detours interrupt routine shopping. |
| 8 | Aesthetic and minimalist design | 3 | **Live:** readable, restrained pages; large illustration and empty merchandise panels consume space that could support decisions. |
| 9 | Error recognition and recovery | 2 | **Source:** specific stock/input messages and retained email; live-search failures are silent, and login offers no recovery route. |
| 10 | Help and documentation | 1 | **Live:** short hints, but no support/help route in header or footer. **Source:** suspension messages request contacting support without providing a destination. |
| | **Total** | **22/40** | **Acceptable — significant improvements needed.** |

## Three strengths

1. **Calm, consistent visual hierarchy.** Desktop headings, prices and primary actions scan well. Typography and green tones support an approachable grocery experience.
2. **Useful discovery and empty states.** Shop filters have explicit labels and category counts. Empty cart explains the next action; the no-results template provides a clear reset. See [shop/index.php:68](C:/Dev/web-based/econsave/app/views/shop/index.php:68).
3. **A sensible operational model in source.** Vendor order copy explains that Econsave staff pack and deliver; staff have a fulfilment board and low-stock queue; rejection dialogs require a reason and offer Cancel. See [vendor/orders.php:5](C:/Dev/web-based/econsave/app/views/vendor/orders.php:5), [staff/dashboard.php:14](C:/Dev/web-based/econsave/app/views/staff/dashboard.php:14), and [reason_dialog.php:9](C:/Dev/web-based/econsave/app/views/partials/reason_dialog.php:9). Protected behavior remains untested.

## Five priority issues

### 1. P1 — Merchandise and brand identification do not support confident buying

**Live:** no visible logo in the header; shop cards use emoji, and the inspected laundry detail shows an emoji plus a one-sentence description. A shopper cannot inspect packaging or reliably distinguish variants.

**Source:** the header requests an absent logo asset; the product helper falls back to emoji. Product templates provide no structured brand, ingredients, dietary/allergen or provenance fields.

**Improve:** restore a resilient wordmark, supply representative product photography, and expose brand, exact pack/weight and relevant product facts. Add food-specific information where applicable and supported by actual data. Tie environmental claims to verified attributes.

Evidence: [header.php:26](C:/Dev/web-based/econsave/app/views/layouts/header.php:26), [helpers.php:95](C:/Dev/web-based/econsave/app/core/helpers.php:95), [detail.php:16](C:/Dev/web-based/econsave/app/views/product/detail.php:16). Suggested command: `$impeccable clarify`.

### 2. P1 — Delivery expectations arrive late and the slots cannot substantiate the promise

**Live:** home/shop/product surfaces do not explain delivery coverage, fee or availability.

**Source:** delivery is RM5 below RM100, free from RM100. Checkout requires login, a nonempty cart and a saved default address; missing addresses redirect to the account page. Four hard-coded time windows are returned irrespective of current time/date, with the first selected automatically. Validation checks membership in that static list; it does not establish bookable capacity or a future time.

**Improve:** surface confirmed coverage and fee terms before basket commitment. Use dated, available slots with cutoffs and require a deliberate choice. Preserve selected delivery/payment values while changing an address.

**Exact payment semantics:** choices are Cash on delivery, Online banking (simulated), and Credit or debit card (simulated). Cash on delivery is the default. The page explicitly says no real payment is taken. Place order creates the order, clears the cart and redirects to its detail page; it is not a payment authorization.

Evidence: [helpers.php:142](C:/Dev/web-based/econsave/app/core/helpers.php:142), [cart.php:36](C:/Dev/web-based/econsave/app/models/cart.php:36), [order.php:8](C:/Dev/web-based/econsave/app/controllers/order.php:8), [checkout.php:28](C:/Dev/web-based/econsave/app/views/order/checkout.php:28), [checkout.php:44](C:/Dev/web-based/econsave/app/views/order/checkout.php:44). Suggested command: `$impeccable harden`. All checkout findings are source-inferred.

### 3. P1 — Authentication breaks purchase continuity and offers no password recovery

**Live:** login has email/password fields and registration, with no forgotten-password or help action. “Log in to see your cart” also conflicts with the guest-accessible cart.

**Source:** checkout invokes `require_login()`, which redirects without a return destination. Successful login routes by role; customers land at home. This adds a detour precisely when purchase intent is highest.

**Improve:** retain a safe return destination, explain why sign-in is needed, resume checkout, and provide password recovery plus a reachable support route.

Evidence: [helpers.php:226](C:/Dev/web-based/econsave/app/core/helpers.php:226), [auth.php:58](C:/Dev/web-based/econsave/app/controllers/auth.php:58), [auth/index.php:17](C:/Dev/web-based/econsave/app/views/auth/index.php:17). Suggested command: `$impeccable onboard`. Login continuation was not executed.

### 4. P1 — Cart edits can look complete while checkout uses previous quantities

**Source:** quantity inputs require Update cart. Go to checkout is a separate link outside that form; it navigates without submitting edits. A shopper who changes quantity and proceeds directly can review the old basket/total. Cart inputs allow up to 99 regardless of stock, while checkout rejects shortages later.

**Improve:** save before advancing, or block continuation with a clear unsaved-changes state. Recalculate totals visibly and constrain quantities to available stock while retaining server checks.

Evidence: [cart/index.php:33](C:/Dev/web-based/econsave/app/views/cart/index.php:33), [cart/index.php:43](C:/Dev/web-based/econsave/app/views/cart/index.php:43), [cart/index.php:56](C:/Dev/web-based/econsave/app/views/cart/index.php:56), [order.php:36](C:/Dev/web-based/econsave/app/controllers/order.php:36). Suggested command: `$impeccable harden`. Populated-cart behavior was not executed.

### 5. P2 — Automatic filtering lacks trustworthy feedback and recovery

**Source:** filtering fetches and swaps results without a loading state, live announcement or visible failure. Non-OK responses return silently; exceptions are swallowed. The explicit Apply button exists only inside `noscript`, leaving no obvious click fallback when JavaScript runs but fetching fails.

**Improve:** announce result changes, show loading and retry states, keep normal form submission available, and retain applied search context. The header search also renders blank after searching, making the two search surfaces feel disconnected.

Evidence: [main.js:224](C:/Dev/web-based/econsave/public/assets/js/main.js:224), [shop/index.php:57](C:/Dev/web-based/econsave/app/views/shop/index.php:57), [header.php:35](C:/Dev/web-based/econsave/app/views/layouts/header.php:35). Suggested command: `$impeccable harden`. Network failure behavior is untested.

## Cognitive load and emotional journey

**Checklist flags: 3/8, moderate by the rubric.** Chunking and minimal choices flag the shop's seven category radios (All plus six categories); working memory flags unsaved cart edits and the login detour. Grouping, hierarchy, single focus, sequential decisions and progressive disclosure are broadly supported. Registration reveals vendor-only fields conditionally.

Other counts: home has six category destinations and eight arrivals; guest navigation has five links; admin navigation defines seven destinations. Product ranges are legitimate browsing choices. Retain useful taxonomy and improve grouping; arbitrarily hiding grocery categories would add friction.

**Journey:** welcoming home → clear route into browsing → uncertainty about exact goods and delivery → potential frustration at login/cart transitions → reassuring order-progress ending in source. The source supplies Placed/Packing/On the way/Delivered and conditional cancellation, but these later states were not observed live ([order/view.php:19](C:/Dev/web-based/econsave/app/views/order/view.php:19)). Strengthen reassurance before purchase as well as after it.

## Persona red flags

- **Jordan:** literal reading of login copy suggests the cart needs authentication, while it does not. Product identity and delivery eligibility remain unanswered; no obvious support route resolves them.
- **Casey:** interruption can leave quantity edits unsaved. Source places the full filter panel before products when stacked and gives cart tables a 560px minimum width; mobile impact belongs to Assessment B and is unverified here ([style.css:213](C:/Dev/web-based/econsave/public/assets/css/style.css:213), [style.css:559](C:/Dev/web-based/econsave/public/assets/css/style.css:559)).
- **Riley:** inspect stale quantity totals, fetch failures, late-day “Today” slots and Back after filter changes. Source uses `history.replaceState`, so intermediate filter states are not separate Back destinations. These are test targets, not reproduced failures.

## Minor observations and questions

- Preserve skip navigation, focus styling and device-local colour-vision settings; their presence does not establish accessibility compliance.
- Vendor order numbers are plain text while staff/admin orders link to details. Define a useful vendor drill-down consistent with their permitted information.
- Five-second notices may vanish before interrupted shoppers read them ([style.css:405](C:/Dev/web-based/econsave/public/assets/css/style.css:405)).
- What should earn the first screen: **price-led essentials / fresh selection / verified lower-waste products**?
- What should a customer know before adding an item: **delivery eligibility / exact product identity / both together**?

## Assessment run notes

No detector, overlay, other assessment, server startup or application-source edits. Existing environment incident notes were consulted. Oversized terminal output and presumed source paths required bounded rereads/discovery; incidents were logged. Responsive inspection timed out, then fresh browser initialization timed out again. Mobile evidence, viewport reset and tab cleanup are unverified. No temporary report files were created; no combined critique snapshot or trend was produced.
