# Browser comment URL can differ from the live tab

- Date: 2026-11-03.
- Context: inspect the storefront referenced by saved browser comments before validating cart and settings changes.
- Intended action: bind the in-app browser tab using the comment URL.
- Exact symptom: `Tab not found in browser 2.`
- Impact: the initial binding returned no tab; browser inspection needed a current inventory.
- Confirmed cause: the saved comments and ambient context referenced the home route, while the live in-app tab had navigated to the login route.
- Recovery: requested `cua.getState()`, located the in-app browser's current tab ID, and used that browser and tab identity for subsequent work.
- Prevention: treat comment URLs as historical evidence. When URL binding fails, refresh the inventory and bind the current tab ID instead of repeatedly retrying the old URL.

## Signup verification diagnosis recurrence

- Date: 2026-11-10.
- Context: confirm that the installed verification page reflects restored private mail settings.
- Symptom: binding the ambient verification URL returned `Tab not found in browser 3.`
- Cause: the existing tab had navigated to Favorites after the ambient snapshot.
- Recovery: refreshed the browser inventory and opened the known verification URL in a separate background tab, preserving the user's current tab. The page showed the development-capture explanation and an enabled verification-request button.
