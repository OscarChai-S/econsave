# Browser screenshot clipping did not match the measured region

- Date: 2026-11-03.
- Context: save a compact preview of the checkout calendar after verifying date-specific delivery times.
- Intended action: measure the delivery-date heading and time-field bounds through the DOM, then pass those bounds to `tab.screenshot({ clip })`.
- Observable symptom: the saved JPEG showed an earlier section of the checkout form and cut off the intended date and time controls, despite returning successfully.
- Impact: the cropped file could not be delivered as calendar evidence.
- Cause: unconfirmed. DOM-to-capture coordinate alignment or scrolling between measurement and capture may have changed the represented region.
- Recovery: inspected the saved file, discarded the misleading crop, retained the valid full-viewport navigation preview, and used the already observed full checkout screenshot and DOM state for calendar verification.
- Prevention: inspect saved screenshots before delivering them. Prefer a fresh viewport screenshot following the last interaction; do not assume that a successful clip call captured the intended elements.
