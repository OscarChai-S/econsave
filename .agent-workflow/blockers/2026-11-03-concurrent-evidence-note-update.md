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
