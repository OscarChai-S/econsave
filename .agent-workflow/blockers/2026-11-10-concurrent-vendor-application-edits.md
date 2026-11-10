# Concurrent vendor-application edits in the shared checkout

## Recurrence: vendor navigation and listing cleanup

- Date: 2026-11-10.
- The basic acceptance script's navigation assertions changed between inspection and patching. The newer assertions already required the shared back-navigation removal requested in this task.
- Recovery: preserve the newer assertions, retry only the missing navigation/listing/footer edits, and avoid replacing whole files in the shared checkout.

- Context: integrate the high-priority customer features while preserving completed account work.
- Symptom: status acquired additional modifications to vendor application/provisioning files, a nullable-applicant schema change and migration `012`, which this task did not create.
- Impact: broad file replacement or migration renumbering could overwrite another active task.
- Recovery: retain those changes, keep the customer-feature migration numbered `011`, and apply narrow schema/controller hunks. Treat guest vendor application changes as concurrent work outside this task's feature report.
- Prevention: recheck working status and relevant diffs before coordinated schema edits; use disjoint files and scoped patches. Regression results must distinguish failures introduced by concurrent changes from this feature work.

## Recurrence: unique cart count task

- Date: 2026-11-10.
- A later diff summary acquired authentication, verification, review and account-documentation changes that were absent from the initial status and were not authored by the cart-count task.
- Recovery: preserved those edits and kept application changes confined to the shared cart-count helper. Updated only the related existing cart assertions and cart manual-verification case.
- Validation impact: the broader basic suite stopped on a pending-registration fixture before reaching cart checks; the separate focused cart suite passed all 27 checks.

## Recurrence: signup-only email verification task

- The signup task observed concurrent cart-model, cart/Favorites acceptance, manual-guide and workflow-note edits that were absent from its initial status.
- Recovery: preserved those changes, used narrow hunks for the signup manual case, and updated only authentication-related acceptance fixtures. Both current customer-feature and basic/account harnesses passed against the combined checkout.
- A multi-file patch also reported stale source context while the intended source edits were present. Targeted inspection established current state before adding missing incident notes; no file was restored from an earlier snapshot.
