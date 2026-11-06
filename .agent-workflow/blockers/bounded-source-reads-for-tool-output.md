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

## Recurrence: cart and settings navigation

- Date: 2026-11-03.
- Reading the full stylesheet, JavaScript, helpers, templates, and skill together returned `Warning: truncated output (original token count: 25497)`.
- Recovered with focused reads of the settings template, gear-menu behavior, badge updates, and responsive navigation rules.
- Keep full stylesheet and script reads separate from supporting documentation; search for the affected selectors first.
- During subsequent checkout work, combining controller reads and a cross-project contextual search again exceeded a smaller response budget. Recovered with separate bounded reads of live-filter behavior and delivery-window helpers before editing those paths.

## Recurrence: header menu visibility and navigation motion

- Date: 2026-11-03.
- A combined skill-reference read, stylesheet excerpt, script excerpt, and repository inventory exceeded the output budget (`Warning: truncated output`).
- The omitted content was not used as evidence. Focused follow-up reads of the header helpers, footer, responsive styles, and existing workflow notes recovered the material needed for this change.
- Keep broad inventories separate from long references, and read only the sections needed for the affected navigation.

## Recurrence: assignment feature coverage audit

- Date: 2026-11-03.
- Context: compare the basic and additional module lists in two supplied images against the current PHP application.
- Observable symptom: a combined numbered read of the order model, staff controller, settings, database schema, and helpers returned `Warning: truncated output (original token count: 10298)`, omitting part of the schema.
- Impact: the omitted schema could not support feature classifications until recovered.
- Cause: batching six files produced too much output despite the requested response budget.
- Recovery: split subsequent reads into smaller groups and recover the schema using a dedicated bounded read; use focused searches for frontend integrations and absent feature candidates.
- Prevention: keep evidence batches under roughly 500 lines and separate complete schema reads from controllers and shared helpers.

## Recurrence: Section 4.3 implementation inventory

- Date: 2026-11-03.
- Combining the administrator controller, user/account templates and shared helpers produced `Warning: truncated output`, omitting part of the user template and account heading.
- Recovery: use separate bounded reads of the omitted account and administrator template sections. Keep controller/model reads separate from long shared-helper files.

## Recurrence: manual verification PR preparation

- Date: 2026-11-03.
- A combined acceptance-harness symbol search, CLI probe, account template and authentication/administrator controller read exceeded the output budget and truncated the account form.
- Recovered the affected profile and password handlers with a bounded read. Inspected the harness preflight, temporary server configuration and cleanup separately before running it.
- Keep long harness searches separate from complete templates and controllers when deriving manual steps; inspect the form's labels, constraints and handlers in bounded batches.
- A later batch combining harness cases and full administrator/recovery templates was also truncated. Recovered the role/session guards and recovery request handler with a smaller dedicated read; kept the subsequent batch within its output budget. Line counts alone are insufficient when individual harness assertions are long.
