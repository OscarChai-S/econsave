# Mobile console navigation inherited a desktop offset

- Date: 2026-11-10.
- Context: visually verify the simplified administrator navigation and new support filters at a 390-pixel viewport.
- Observable symptom: the horizontal console navigation covered the “Support inbox” heading and part of its introduction. DOM geometry showed the navigation at `top: 90px` with `position: relative`, overlapping the following content.
- Confirmed cause: the existing mobile rule changed the desktop sidebar from sticky to relative positioning without clearing its desktop `top: 90px` offset.
- Impact: removing the shared back strip exposed a confusing gap and concealed the page heading on phones.
- Recovery: the attempted narrow patch reported missing old context; focused inspection found the intended `top: 0` reset already present, but this incident note absent. Preserve the current stylesheet and reload to verify the navigation and heading bounds.
- Verified outcome: after reload at 390 pixels, the sidebar's bottom was approximately 283 pixels and the heading began at 311 pixels. The computed offset was `0px` and there was no horizontal document overflow.
- Prevention: clear sticky offsets whenever responsive navigation changes positioning mode; include phone viewport checks when removing shared navigation elements.
