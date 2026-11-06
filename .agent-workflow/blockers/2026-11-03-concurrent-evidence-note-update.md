# Concurrent evidence-note update invalidated patch context

- Date: 2026-11-03.
- Context: finish Assessment B and incorporate the parent's browser-cleanup confirmation.
- Intended action: update the report and the existing interrupted-handoff incident together.
- Symptom: `apply_patch verification failed: Failed to find expected lines` for the incident's status entry.
- Cause: the parent had already updated that shared incident, including a cleanup-recovery paragraph, after the replacement reviewer read it.
- Impact: the patch was rejected and the report still needed the cleanup update. A focused content check confirmed that the report paragraph had not changed.
- Recovery: reread only the shared incident, retained the parent's newer content, and applied the report update independently.
- Prevention: assign one writer per shared incident when possible; refresh mutable shared notes immediately before context-dependent patches, and keep independent artifact updates separate.

## Recurrence: concurrent storefront source refinements

- Date: 2026-11-03.
- During browser-comment implementation, later source inspection showed additional navigation-selection transitions and a compact cart badge that were absent from the initial clean working tree and were not introduced by this workflow.
- Impact: the initial cart-width measurement no longer described the exact final implementation; a shared blocker note also gained another workflow's evidence.
- Recovery: retained those newer changes, kept subsequent edits to the requested filter, checkout, and login behavior, and revalidated the current rendered navigation rather than restoring earlier file snapshots.
- Prevention: use narrow contextual patches in shared checkouts. Recheck relevant final source and behavior when another writer changes the same files during verification.
- Responsive verification initially reported a 390-pixel document against a 375-pixel client width immediately after navigation. A fresh screenshot showed no overflowing elements; the settled measurement was 375 pixels for both. Reobserve layout after navigation and viewport changes before treating an intermediate measurement as an application defect.

## Recurrence: listed-issue implementation audit

- Date: 2026-11-06.
- Context: inspect the current application for a user-supplied list of navigation, validation, cart, checkout and permission issues.
- Observable symptom: a later status check showed new changes to the shop template, shared header and stylesheet that were absent at the audit's initial status check. The previously open shop tab showed older price-field labels than a newly opened tab.
- Impact: an older browser tab was not reliable evidence of the latest markup, and the final working-tree changes could not all be attributed to this audit.
- Recovery: inspected the narrow diffs and retained the concurrent edits. They changed price-filter presentation and stylesheet cache versioning; the audited checkout sticky rule, home-link markup and authorization handlers remained unchanged.
- Prevention: record initial status, inspect final diffs for relevant concurrent changes, and distinguish edits made by the audit from unrelated work in the shared checkout.

## Recurrence: implementing the listed issues

- Date: 2026-11-06.
- During implementation and browser verification, another workflow changed shop filtering, cart persistence, order/cart commit behavior, the front controller, asset versioning and related documentation in the shared checkout.
- Recovery: preserved those changes and inspected the cart/order/front-controller diffs. Retained their database-error handling when adjusting quantity validation and removal behavior.
- Validation: the expanded acceptance harness and browser fixture ran against the combined current source rather than an earlier copy. Final validation is repeated after the last local changes.
- Prevention: use narrow patches, retain newer return-value/error checks, and avoid attributing all final working-tree changes to one task.

## Recurrence: account cart persistence

- Date: 2026-11-06.
- Context: add database-backed shopping carts, then validate login/logout and checkout.
- Observable symptom: later diffs showed new role checks, email/quantity validation and acceptance-harness changes in shared files that were absent from the initial working-tree inventory.
- Impact: the implementation and verification needed to account for these newer changes; the complete diff could not be attributed to this task.
- Recovery: inspected the affected authentication, cart, order and bootstrap diffs; retained the other changes and confirmed the persistence calls remained intact. Ran the new isolated cart harness and the current basic-module harness against the shared checkout.
- Prevention: use narrow patches, preserve newer edits and validate the current files before reporting task-specific changes.
- Cleanup verification: a broad temporary-schema query matched two basic-module verification databases after this task's harnesses had completed. Their ownership was not assumed and they were not deleted. The cart-specific schema query returned zero; each completed harness had cleaned up its own exact generated names.
