# In-app browser binding reports an unavailable user capability

- Date: 2026-11-03.
- Context: verify a scoped Cart navigation-highlight spacing fix in the existing in-app browser.
- Intended action: inspect the existing tab and measure the Cart link, decorative highlight, and badge.
- Exact error: `browser.user is unavailable.`
- Impact: both an existing tab handle and a fresh binding by the current tab and browser IDs failed before page inspection.
- Cause: unconfirmed browser integration or runtime capability mismatch. Browser inventory still lists the expected in-app browser and tab.
- Troubleshooting: refreshed the full browser inventory and retried the existing tab using its explicit browser and tab IDs; the same error recurred.
- Recovery: reset the computer-use JavaScript session. The first binding with the previous browser ID returned `Tab not found in browser 3.` A fresh browser inventory showed that the in-app browser had a different numeric ID after reset. Binding the existing tab using that refreshed ID succeeded.
- Verified result: inspected the rendered Cart highlight and saved a screenshot. Its width excludes the 18-pixel badge reserve and leaves 14 pixels of padding on each side of the label.
- Prevention: do not repeatedly retry stale handles or assume a listed tab guarantees working page control. Refresh the inventory once, then reset the integration session when a fresh explicit binding reports the same capability error. Refresh browser identities after reset instead of reusing numeric IDs from the old session.

## Recurrence: favorites placement brainstorming

- Date: 2026-11-10.
- Context: inspect the existing favorites navigation and product controls before proposing alternative placements.
- Intended action: bind the ambient local application tab through `cua.getTab` with browser `iab`.
- Exact symptom: `Browser is not available: iab`.
- Impact: the supplied ambient tab could not be visually inspected through this browser provider.
- Likely cause: the ambient browser context and the computer-use provider do not expose the same browser identity in this session; not confirmed.
- Recovery: inspected the actual header, shop filters, home categories, product cards, product detail, cart, favorites template, and shared styles. This supplies enough implementation context for placement ideas without claiming a live visual review.
- Prevention: treat ambient browser context as a hint, not proof that a matching provider is available. For a task requiring screenshots, refresh the provider inventory and bind a reported identity; for source-grounded brainstorming, continue with templates and styles.
- Follow-up recovery: during card-label implementation, `cua.getState()` exposed the in-app browser under numeric ID `3`. Binding with that reported identity succeeded. The ambient tab had since navigated elsewhere, so a separate hidden shop preview was used for verification. Prefer inventory IDs over assuming `iab` is a bindable provider name.

## Recurrence: browser identities changed before card-only verification

- Date: 2026-11-10.
- Context: visually verify reverting Save/Saved labels and retaining hearts only inside product cards.
- Intended action: open a hidden shop preview using the previously observed in-app browser ID.
- Exact error: `Capability is not available: visibility`.
- Evidence and cause: a fresh browser inventory showed that ID `3` now referred to Chrome, while the in-app browser was ID `2`. The old numeric ID no longer identified the same provider.
- Impact: the first preview creation failed before opening the target page.
- Recovery: used `cua.listBrowsers()` to resolve the current in-app browser and opened the same hidden preview successfully through its reported ID.
- Prevention: after an integration restart or a capability mismatch, refresh the lightweight browser inventory once before reusing numeric provider identities. Do not assume they remain stable across runtime changes.
