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

## Recurrence: listed-issue implementation audit

- Date: 2026-11-06.
- Context: verify navigation, validation, cart, checkout, inventory and role restrictions against a user-supplied checklist.
- Observable symptom: a batch containing skill instructions, manual-verification documentation and an acceptance-harness excerpt returned `Warning: truncated output (original token count: 14662)`.
- Impact: omitted documentation was not treated as verification evidence.
- Recovery: switched to focused symbol searches and bounded reads of the controllers, templates and interaction handlers relevant to each checklist item.
- Prevention: keep skill references separate from long verification guides; locate relevant harness cases with `rg -n` before reading excerpts.

## Recurrence: listed-issue implementation

- Date: 2026-11-06.
- A combined read of several controller excerpts, templates, helpers and detector notes exceeded a 4,200-token output budget and truncated the middle of the response.
- The missing footer/script context was recovered with a focused search before patching it. Subsequent reads use smaller groups and larger budgets only where justified.

## Recurrence: account-header preview refinement

- Date: 2026-11-06.
- Context: revise the preview to retain an obvious Settings entry point.
- A combined read of the updated visualization skill and existing preview returned `Warning: truncated output (original token count: 13151)`, omitting part of the skill guidance.
- Recovery: reread the complete active skill in bounded sections and read its `tweak.md` reference separately before authoring.
- Prevention: read the active skill completely before looking up version-dependent supporting filenames; keep preview markup separate from skill-contract reads.

## Recurrence: persistent shopping cart

- Date: 2026-11-06.
- Context: inspect session handling, schema updates and the existing acceptance harness before adding account-backed carts.
- Observable symptom: combined source reads returned `Warning: truncated output` and omitted parts of the schema, routing and acceptance checks.
- Impact: omitted sections required focused follow-up reads before implementation.
- Recovery: read only the relevant function and harness intervals in separate calls; keep the existing long incident log out of source-reading batches.
- Prevention: budget batches by estimated text size, including long assertions and pre-existing diffs; prefer at most two short source excerpts per response.

## Recurrence: Favorites implementation

- Date: 2026-11-06.
- Context: inspect the cart harness, database guidance, UI rules and design instructions before implementing Favorites.
- Symptom: the combined read exceeded its output budget and returned `Warning: truncated output`; part of the database guidance and design instructions was omitted.
- Recovery: read the craft guidance separately with bounded JavaScript, schema and database-documentation excerpts before editing.
- Prevention: avoid combining complete test harnesses and skill references with broad CSS/JavaScript searches in one response.

## Recurrence: stylesheet encoding diagnosis

- Date: 2026-11-06.
- Context: locate the running application and verification harness for garbled menu and alert icons.
- Observable symptom: a batch of two harness excerpts and several incident notes returned `Warning: truncated output`; a later search for `content:` also matched unrelated flex alignment declarations.
- Impact: omitted material required focused follow-up reads; it was not treated as evidence.
- Recovery: restrict stylesheet searches to non-ASCII text and CSS `content` string values; read incident tails separately from harness excerpts.
- Prevention: avoid broad `content:` searches, which also match `justify-content:`; keep complete skill references out of source-reading batches.

## Recurrence: revised account-system proposal

- Date: 2026-11-06.
- Context: inspect migration guidance and existing verification callers before writing the account-system implementation plan.
- Observable symptom: a combined README/database-guide/basic-module-guide/harness read returned `Warning: truncated output (original token count: 10000)`.
- Impact: part of the basic-module documentation was omitted and required a separate focused read; no verification result is inferred from omitted output.
- Cause: long documentation was batched with a broad harness symbol search.
- Recovery: read the short basic-module guide separately and restrict subsequent harness reads to relevant line intervals.
- Prevention: read documentation separately from test-call-site inventories and keep batches below approximately 4,000 tokens when line lengths vary.
- Implementation recurrence: batching the Impeccable new-work reference with configuration and administrator templates again truncated the output. Recovered the reference's final instructions and craft floor separately before editing UI; the approved proposal already settles the visual direction and keeps the incumbent design.
- A later 4,300-token test-call-site inventory also truncated at 5,444 tokens. Focused follow-up reads recovered the harness environment and cleanup contracts before adding account checks; future inventories should be separate from long test excerpts.

## Recurrence: pull request preparation

- Date: 2026-11-06.
- Context: inspect prior GitHub recovery notes, account documentation and acceptance harness prerequisites.
- Symptom: a combined read returned `Warning: truncated output (original token count: 11043)`.
- Impact: parts of the harness excerpts were omitted; no test result was inferred from the missing output.
- Recovery: separately read the main harness initialization and search only for execution, summary and cleanup symbols.
- Prevention: keep incident-note reads separate from long implementation guides and limit each harness excerpt to the prerequisites needed for the next command.
