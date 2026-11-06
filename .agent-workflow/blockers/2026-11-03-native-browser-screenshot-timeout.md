# Native browser screenshot timed out during mobile inspection

- Date: 2026-11-03
- Status: partial capture recovery; review completed from saved screenshots and source
- Context: Assessment B, an assessment-owned Chrome tab, product detail at a temporary 390 × 844 viewport.
- Intended action: save a native full-page screenshot.

## Exact sanitized symptom

`Timed out after 5000ms waiting for CDP command Page.captureScreenshot.`

The read-only DOM inspection completed before the capture attempt. The remaining operations in that tool call (cart and authentication navigation) did not run.

## Impact and likely cause

One full-page screenshot was not saved. The browser tab remained connected and returned its accessibility state afterward. The failure is isolated to the native capture operation; no evidence establishes an application failure or a browser disconnection.

## Recovery and prevention

- Read the connected browser's `browser-troubleshooting` and `screenshots` documentation.
- Confirmed the existing tab was still usable using accessibility state.
- Continue with a native viewport-only capture rather than replacing the exposed browser API with a custom automation script.
- Retain the exact measured DOM evidence even if a screenshot cannot be recovered.
- Check screenshot encoding when persisting native image bytes; the browser documents JPEG output.

## Final evidence and cleanup

A saved product viewport screenshot was available to the replacement evidence reviewer, together with desktop and mobile captures for other representative routes. No complete mobile product-page screenshot or original DOM measurements were recovered, so the report limits its claim to the action being below the captured viewport.

The parent later reset the browser viewport through the documented capability and closed the remaining critique-owned tab. No custom browser automation or overlay server was used as a workaround.

## Recurrence: restored Help navigation

- A full-page screenshot of `/support` returned the same 5000ms `Page.captureScreenshot` timeout after the restored footer link successfully opened the page.
- The accessibility state confirmed the FAQ, help-request form and footer destinations. This was a capture failure rather than a failed navigation.
- Reused the documented viewport-only screenshot workaround successfully, saved `restored-help.jpg`, inspected the image and closed the verification tab.

## Recurrence: Favorites desktop preview

- Date: 2026-11-06.
- Context: capture the implemented Favorites page after confirming heart toggles, Add to cart, and cart removal in the browser.
- Symptom: `tab.screenshot({ fullPage: true })` returned `Timed out after 5000ms waiting for CDP command Page.captureScreenshot.`
- Impact: the full-page preview was not saved; the tab and completed interactions remained usable.
- Recovery: read the browser troubleshooting and screenshot guidance, then use `tab.screenshot({ fullPage: false })`. Desktop and 390-by-844 mobile viewport JPEG captures succeeded.
- Prevention: use viewport-only JPEG captures for this connected browser; inspect additional content by scrolling rather than repeatedly requesting unsupported full-page capture.
