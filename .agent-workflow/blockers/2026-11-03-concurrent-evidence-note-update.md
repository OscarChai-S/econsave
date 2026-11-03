# Concurrent evidence-note update invalidated patch context

- Date: 2026-11-03.
- Context: finish Assessment B and incorporate the parent's browser-cleanup confirmation.
- Intended action: update the report and the existing interrupted-handoff incident together.
- Symptom: `apply_patch verification failed: Failed to find expected lines` for the incident's status entry.
- Cause: the parent had already updated that shared incident, including a cleanup-recovery paragraph, after the replacement reviewer read it.
- Impact: the patch was rejected and the report still needed the cleanup update. A focused content check confirmed that the report paragraph had not changed.
- Recovery: reread only the shared incident, retained the parent's newer content, and applied the report update independently.
- Prevention: assign one writer per shared incident when possible; refresh mutable shared notes immediately before context-dependent patches, and keep independent artifact updates separate.
