# Bound source reads to prevent truncated tool output

- Date: 2026-11-03
- Context: an independent UX review required reading a long skill reference and several numbered application templates.
- Observable symptom: combined terminal reads returned `Warning: truncated output` and omitted portions of the requested material.
- Impact: omitted source and contract details could not be treated as reviewed evidence; focused follow-up reads were necessary.
- Cause: the combined response exceeded the tool's output budget.
- Attempts: increasing the requested output budget still produced an overly large combined response.
- Workaround: read the reference and source in bounded sections, keep each response small, and use focused `rg -n` searches to verify citations.
- Prevention: estimate output size before batching; split long contracts, stylesheets, and scripts into separate bounded reads. Never infer omitted contents from surrounding output.
- Scope: this is a tool-output limitation, not an application defect.

## Recurrence: Assessment B saved-evidence recovery

- Date: 2026-11-03.
- A combined numbered-template read and broad contextual CSS/JavaScript search returned `Warning: truncated output (original token count: 20534)`.
- The response omitted part of the authentication template and script evidence. No conclusion was drawn from the omitted text.
- Recovery succeeded with explicit line intervals and narrow searches for the live-results implementation, login errors, product visuals, and responsive rules.
- Keep recovery reads below the response budget; broad CSS patterns such as `--` match most token usage and defeat otherwise focused searches.

## Recurrence: visual rollback

- A combined diff of the visual templates, stylesheet, helpers and JavaScript was truncated during the design rollback.
- Recovered the missing evidence with separate bounded reads of the stylesheet, header, footer, cart and shop changes before editing.
- Treat full-project diffs as inventories, then inspect each affected surface separately when preparing a selective rollback.

## Recurrence: storefront interaction fixes

- Date: 2026-11-03.
- Combining skill references, JavaScript, and several PHP templates exceeded the response budget (`Warning: truncated output`).
- Recovered with bounded JavaScript and stylesheet reads and focused template reads before making changes.
- Keep skill documentation and large source inventories in separate calls when their combined size would exceed the output budget.
