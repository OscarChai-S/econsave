# Signup inserted customer records before verification

- Date: 2026-11-10.
- Context: enforce the requirement that failed or incomplete signup verification must not save a user account in the database.
- Exact symptom: `node scripts/verify-customer-features.mjs` failed with `AssertionError [ERR_ASSERTION]: unconfirmed signup creates no user account in the database`.
- Confirmed cause: the registration controller called `user_create_customer` before issuing the signup email. Delivery failure was ignored, leaving a pending user record and associated database token even when signup could not complete.
- Impact: failed or abandoned signups appeared in the database and reserved usernames/emails.
- Recovery: stage validated details and password/token hashes in expiring private filesystem storage. Create the active verified customer and audit event in one database transaction only after confirming a valid link. Preserve the older verification path for existing pending accounts without deleting installed data. Report mail or staging failures on the signup form.
- Verification: the original regression now passes. All 102 customer-feature checks and 255 basic/account checks passed using disposable databases and controlled capture. They cover failed mail, unavailable storage, invalid/expired/replayed links, CSRF, database rollback, retry, cleanup, identifier-shared login blocking, uniqueness conflicts, normal signup, later login and recovery. PHP syntax checks passed for all eight affected PHP files; all three changed JavaScript harness modules passed syntax checks.
- Remaining limitation: this account-persistence fix does not configure an external sending provider. The localhost mail configuration remains a private capture, as recorded in the separate transport incident.
- Prevention: keep the no-user-before-confirmation assertion at the real registration HTTP seam. Isolate draft storage alongside the test database, sessions and mail capture. Never use successful local capture as evidence of external inbox delivery.
