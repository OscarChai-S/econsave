# Browser form actions can return stale state around navigation

## Vendor listing cleanup recurrence

- Date: 2026-11-10.
- Context: inspect the product editor, then return to the create-listing page for responsive verification.
- Symptom: clicking the top Sell link returned successfully, but the subsequent accessibility/DOM reads and screenshot still showed `Edit product`, and the current URL remained the edit route.
- Impact: that snapshot could not verify the create-listing layout.
- Cause: unconfirmed navigation/readiness behavior; no application change was made on this evidence alone.
- Recovery: checked the actual URL, navigated directly to the already observed `/sell` route, and verified the new heading and absence of the aside. Desktop and 390-pixel checks then passed without horizontal document overflow.
- Prevention: verify the actual route and heading before attributing layout measurements to a destination page; use a fresh navigation to an observed route when a link action leaves the prior page visible.

- Date: 2026-11-06.
- Context: verify the listed-issue fixes against disposable accounts served by the acceptance harness's browser mode.
- Intended action: log in through the browser and inspect customer checkout and staff inventory.
- Observable symptoms: some Playwright fill/click/Enter sequences returned the previous login accessibility tree; a native click using a stale button index reported `Timed out after 10000ms waiting for CDP command DOM.getContentQuads`; a later selector reported `Playwright selector deadline exceeded`, and waiting for the staff dashboard URL timed out.
- Impact: an unchanged immediate snapshot could not establish whether login had completed. Customer navigation subsequently appeared, while staff login required a different input path.
- Cause: unconfirmed browser interaction/readiness mismatch. Browser console diagnostics returned no application errors.
- Troubleshooting: refreshed accessibility state and inspected a screenshot rather than treating the old form as proof of a failed login. Read-only DOM input values were privacy-redacted, so their apparent lengths were not used as evidence about actual input.
- Successful workaround: obtain fresh accessibility indices, use native `typeText` on the email/password fields and `pressKey` with Return. The staff inventory page loaded, with no shopping or selling navigation. The UI then added 3 units to an existing stock of 20, producing 23.
- Other verified outcomes: customer wheel autosave, decimal guidance and checkout navigation worked. Checkout summary computed as `position: static` at desktop and 390-pixel phone widths; the phone document did not overflow horizontally. The temporary viewport was reset.
- Prevention: prefer a fresh state check after navigation, use native form input when browser locator actions remain ineffective, and do not reuse old element indices after the page changes. Avoid retrying a submission until current state shows whether the first one completed.
- Cleanup: the browser verification session was resumed and the acceptance harness completed successfully, removing its temporary server, databases, uploads and sessions.
