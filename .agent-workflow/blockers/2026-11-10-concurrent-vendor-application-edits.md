# Concurrent vendor-application edits in the shared checkout

- Context: integrate the high-priority customer features while preserving completed account work.
- Symptom: status acquired additional modifications to vendor application/provisioning files, a nullable-applicant schema change and migration `012`, which this task did not create.
- Impact: broad file replacement or migration renumbering could overwrite another active task.
- Recovery: retain those changes, keep the customer-feature migration numbered `011`, and apply narrow schema/controller hunks. Treat guest vendor application changes as concurrent work outside this task's feature report.
- Prevention: recheck working status and relevant diffs before coordinated schema edits; use disjoint files and scoped patches. Regression results must distinguish failures introduced by concurrent changes from this feature work.
