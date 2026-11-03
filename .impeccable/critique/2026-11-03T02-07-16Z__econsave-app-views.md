---
target: overall Econsave website improvement review
total_score: 22
max_score: 40
na_heuristics:
p0_count: 0
p1_count: 3
timestamp: 2026-11-03T02-07-16Z
slug: econsave-app-views
---
Method: dual-agent (A: 01a19f0f-fd41-7000-9e8d-ca6071fef2b4 · B evidence: 01a19f10-316c-7b23-92cc-de1e9c94d9d5 · B recovery: 01a19f24-3d6f-70c1-adbe-33db0c8db7ca).

# Econsave website design critique

Reviewed November 3, 2026. Stable target: `C:/Dev/web-based/econsave/app/views`. The local Apache alias serves this checkout directly.

Desktop review covered home, shop, product detail, empty cart, login and registration. Saved narrow-screen screenshots add mobile evidence. Checkout, account, settings, selling and vendor/staff/admin surfaces were examined in source. Authenticated rendering, populated-cart transactions, order placement and assistive-technology operation were not exercised.

## Design specificity and overall impression

**The green palette and typography provide a coherent foundation, but the storefront still presents as an unfinished grocery prototype.** Missing visible branding, a scene explicitly marked as a dummy image, and emoji merchandise undermine confidence in the actual products. The most valuable improvements are dependable cart/checkout behavior, identifiable merchandise, and quicker mobile access to products.

Keep the calm visual language. Strengthen the product evidence and the shopping journey before adding expressive motion.

The deterministic scan emitted zero findings because the directory walker excluded all 35 PHP templates. It scanned zero eligible files; this is a coverage limitation, not a clean result. There are no emitted rule names or finding locations, and no false positives to adjudicate. Live detector overlays were unavailable because browser evaluation was read-only. The visual assessment uses native screenshots and source evidence.

The independent technical assessment corroborates the mobile discovery burden and adds concrete gaps in result announcements and input/error associations. These are screenshot/source findings, not detector results.

## Design health score

Scores are review judgments from 0 (absent/broken) to 4 (excellent), not measured usability-test results. All ten heuristics apply to the transactional website.

| # | Heuristic | Score | Main issue |
|---|---|---:|---|
| 1 | Visibility of system status | 2/4 | Live filtering has no loading, failure or result announcement. |
| 2 | Match with the real world | 3/4 | Familiar RM prices and units; delivery slots lack concrete dates. |
| 3 | User control and freedom | 2/4 | Checkout intent is lost through authentication. |
| 4 | Consistency and standards | 3/4 | Shared visual system; customer navigation lacks active-page marking. |
| 5 | Error prevention | 2/4 | Unsaved quantity edits and static delivery choices remain exposed. |
| 6 | Recognition rather than recall | 2/4 | Emoji cannot identify exact goods; handoffs require remembering context. |
| 7 | Flexibility and efficiency | 2/4 | Search/filter/sort help; manual cart saving and login detours add work. |
| 8 | Aesthetic and minimalist design | 3/4 | Readable foundation; placeholder imagery consumes valuable space. |
| 9 | Error recognition and recovery | 2/4 | Some useful validation; silent fetch failure and no password-recovery action. |
| 10 | Help and documentation | 1/4 | No reachable support destination in the observed header/footer. |
| | **Total** | **22/40** | **Acceptable; significant improvement needed.** |

## What is working

- **A coherent visual system:** forest green, pale surfaces, readable type, consistent cards and clear primary actions.
- **Useful discovery foundations:** labeled search, category counts, sorting, stock cues and helpful empty/no-results states.
- **A sensible operational model in source:** vendor listing review, staff fulfilment/inventory queues and administrative controls have distinct purposes. Preserve these task boundaries while refining the interface.

## Priority improvements

### 1. [P1] Make cart edits reliable before checkout

**Evidence:** source-confirmed risk; populated-cart behavior was not transaction-tested.

Quantity inputs require a separate **Update cart** submission. **Go to checkout** is an independent link outside that form, so changing a quantity and immediately proceeding does not submit that change. The interface can display an edited value while checkout uses the previous basket. Inputs also allow up to 99 irrespective of available stock.

**Fix:** save changes before advancing, visibly recalculate totals, and clearly distinguish saving/saved/error states. Constrain quantities to available stock while retaining server validation. If manual saving remains, block checkout until edits are submitted.

Evidence: [cart template](C:/Dev/web-based/econsave/app/views/cart/index.php:33), [checkout link](C:/Dev/web-based/econsave/app/views/cart/index.php:56), [stock validation](C:/Dev/web-based/econsave/app/controllers/order.php:36).

Suggested command: `$impeccable harden`.

### 2. [P1] Replace prototype assets with identifiable merchandise and branding

**Evidence:** observed desktop/mobile; corroborated in source.

The header's requested logo asset is absent, leaving no visible wordmark. The homepage illustration contains “Dummy image: replace with your own.” Many merchandise panels show emoji instead of packaging or produce photography. The inspected product detail provides very little information to distinguish a variant.

**Fix:** provide a resilient Econsave wordmark, replace the dummy scene with purposeful category/product imagery, and show real product photos where available. Present exact brand, pack size/weight and relevant product facts. Add ingredient, dietary, storage or provenance information only when supported by actual product data. Substantiate environmental claims with inspectable attributes.

Evidence: [header asset](C:/Dev/web-based/econsave/app/views/layouts/header.php:26), [homepage scene](C:/Dev/web-based/econsave/app/views/home/index.php:16), [dummy illustration](C:/Dev/web-based/econsave/public/assets/images/shop-placeholder.svg:9), [visual fallback](C:/Dev/web-based/econsave/app/core/helpers.php:95), [product detail](C:/Dev/web-based/econsave/app/views/product/detail.php:16).

Suggested commands: `$impeccable layout` and `$impeccable clarify`.

### 3. [P1] Preserve checkout intent and explain delivery earlier

**Evidence:** absent delivery guidance and password recovery observed on public pages; continuation and slot behavior identified in source.

Checkout redirects signed-out customers to login without retaining the destination. Successful customer login sends them home. A missing default address creates another detour through the account page.

Delivery costs RM5 below RM100 and is free from RM100, but those rules are not explained on the observed discovery/product surfaces. Four hard-coded delivery windows are offered regardless of date, current time or capacity; the first is preselected.

**Fix:** carry a safe return destination through login and address creation, preserve checkout selections, and resume the intended task. Explain verified delivery terms earlier. Use dated, available slots with cutoffs and a deliberate selection. Provide password recovery and an actual support destination.

Evidence: [login requirement](C:/Dev/web-based/econsave/app/core/helpers.php:226), [login redirect](C:/Dev/web-based/econsave/app/controllers/auth.php:58), [checkout handoffs](C:/Dev/web-based/econsave/app/controllers/order.php:8), [delivery slots](C:/Dev/web-based/econsave/app/core/helpers.php:142), [delivery calculation](C:/Dev/web-based/econsave/app/models/cart.php:36).

This is a project with simulated payment choices. Checkout explicitly says no real payment is taken; placing an order creates a database order and clears the basket. Preserve that truthful explanation.

Suggested commands: `$impeccable onboard`, `$impeccable harden` and `$impeccable clarify`.

### 4. [P2] Put products within easy reach on mobile

**Evidence:** saved mobile shop capture plus responsive CSS.

On the narrow shop view, the full search/category/price/stock/sort filter panel appears before merchandise. Product cards then occupy one column with large, mostly empty emoji panels. Browsing everyday essentials requires extensive scrolling.

**Fix:** use a compact filter/sort control with applied-filter summaries and a collapsible panel or accessible sheet. Keep product count and first products close to the page heading. Use compact product rows or a carefully tested two-column layout where labels and controls remain readable. Replace the tightly arranged category scene with a robust small-screen category layout. On product detail, reduce empty visual space so quantity and Add to cart are closer to the price. Test populated-cart tables separately; their 560px minimum width is a source-level mobile concern.

Evidence: [mobile shop capture](C:/Dev/web-based/.impeccable/assessment-b-assets/shop-390.jpg), [shop form](C:/Dev/web-based/econsave/app/views/shop/index.php:12), [shop product grid](C:/Dev/web-based/econsave/public/assets/css/style.css:533), [mobile stacking](C:/Dev/web-based/econsave/public/assets/css/style.css:559), [cart table width](C:/Dev/web-based/econsave/public/assets/css/style.css:213).

Suggested commands: `$impeccable adapt` and `$impeccable layout`.

### 5. [P2] Make dynamic results and validation explain what happened

**Evidence:** source-confirmed behavior; network failures were not induced.

Live filtering replaces results without announcing loading, success or errors. Non-success responses return silently and exceptions are swallowed. The visible Apply fallback is inside `noscript`, so it does not help when JavaScript runs but its fetch fails. The header search does not retain the current query.

**Fix:** show a loading state, announce result counts, preserve search context and display a retry or ordinary form-submission route after failure. Associate field errors with their inputs, focus an error summary when appropriate, and ensure notices remain available long enough for interrupted shoppers.

Evidence: [live search](C:/Dev/web-based/econsave/public/assets/js/main.js:224), [filter fallback](C:/Dev/web-based/econsave/app/views/shop/index.php:57), [header search](C:/Dev/web-based/econsave/app/views/layouts/header.php:35), [login error fields](C:/Dev/web-based/econsave/app/views/auth/index.php:29).

Suggested commands: `$impeccable harden` and `$impeccable audit`.

## Cognitive load and emotional journey

The initial design assessment flagged three of eight cognitive-load checks: chunking, minimal choices and working memory. Shop presents seven category choices including All; home presents six category destinations and eight arrivals. These counts identify grouping opportunities, not a reason to remove useful grocery categories.

The more consequential burden is remembering unfinished cart edits and reconstructing checkout after login/address detours. On mobile, the initial filter panel also delays the shopping decision.

The journey starts calm and welcoming, becomes uncertain around exact merchandise and fulfilment, and risks frustration during cart/checkout handoffs. Source provides a reassuring order-progress ending, but authenticated order states were not observed live.

## Persona red flags

- **Jordan, first-time shopper:** no visible wordmark, insufficient merchandise identification, late delivery information and no obvious support route.
- **Casey, interrupted mobile shopper:** filters precede goods, cards require long scrolling and quantity edits can remain unsaved.
- **Riley, edge-case tester:** static “Today” slots, silent fetch failures and checkout using prior basket quantities deserve targeted behavioral validation.

## Minor improvements and operational follow-up

- Add active-page indication to customer navigation, consistent with the role panels.
- Make colour-vision preferences discoverable to signed-out visitors; the current settings route requires login.
- Correct login copy that implies customers must sign in to view the guest-accessible cart.
- Review role dashboards with representative authenticated data: empty queues, long product names, large inventories, permission changes and actionable order links. Their source organization is promising; their complete runtime experience remains unverified.
- Preserve existing skip navigation, focus styling and reduced-motion support. Validate keyboard flow, field-error relationships and palette contrast before making accessibility claims.
- Keep five-second notices available in a persistent location where loss of that message would obstruct recovery.

## Questions to consider

- What information must a shopper know before confidently adding the first product?
- Could an interrupted shopper resume with the same quantities, address and checkout intent without reconstructing prior work?
