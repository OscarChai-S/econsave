# Browser reload retained an outdated stylesheet

- Date: 2026-11-06.
- Context: verify a scoped shop price-filter layout after updating its PHP template and shared stylesheet.
- Intended action: reload the existing local shop tab and confirm the new labeled price inputs.
- Observable symptom: the new template rendered, but `.price-field` computed as `display: block` and `.price-input` as `position: static`, despite the source declaring grid and relative positioning. Currency prefixes appeared beside labels instead of inside inputs.
- Impact: the rendered layout did not match the implementation after a normal reload.
- Confirmed evidence: an independent HTTP request for the stylesheet returned status 200 and contained both new selectors. The browser stylesheet URL had no version parameter.
- Likely cause: the in-app browser reused the cached unversioned stylesheet.
- Recovery: append the stylesheet's file modification timestamp to its URL in the shared PHP header. Reloading then requests a new URL when the stylesheet changes.
- Prevention: version shared static stylesheet URLs, and compare computed styles with source rules when fresh markup appears with an older layout. A successful template reload alone does not prove that styles refreshed.
