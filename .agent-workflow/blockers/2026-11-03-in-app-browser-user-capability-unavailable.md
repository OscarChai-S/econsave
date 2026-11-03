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
