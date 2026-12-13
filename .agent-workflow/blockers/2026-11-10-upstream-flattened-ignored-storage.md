# Upstream directory flattening leaves ignored runtime storage behind

- Date: 2026-11-10.
- Context and intended action: pull the newly merged feature PR and subsequent upstream directory restructure onto local `main`.
- Observable condition: upstream moves `econsave/app`, `public`, `database`, `docs`, `scripts`, and `storage` to the repository root. Git moves the tracked storage ignore file but leaves ignored runtime files in the original `econsave/storage` directory.
- Impact: the pull and fast-forward succeed, but the old runtime directory becomes untracked without its former ignore protection. The private local configuration exists at the old path and is absent from the new root `storage` path. A later blanket stage could otherwise include old private runtime data, and the new application location does not automatically inherit that configuration.
- Investigation: confirmed HEAD matches `origin/main` at `db80b44`, there are no unmerged files, both original workflow-note edits remain, and private-configuration existence differs between the old and new storage paths. File contents were not printed or included in this note.
- Recovery: leave runtime data in place and add a local catch-all `econsave/storage/.gitignore` containing `*`, which also ignores itself. The new tracked root storage ignore file remains intact. Do not migrate runtime data, change Apache configuration, or reimport the database as part of a source-only pull.
- Remaining limitation: local configuration and runtime data need an explicit deployment migration before the restructured application can use them. Source synchronization is complete; runtime migration has not been performed.
- Prevention: when moving directories with ignored runtime data, include deployment instructions for preserving and migrating those files, and check the old directory's ignore protection after checkout.

## Signup verification failure after restructure

- Date: 2026-11-10.
- Context: investigate the signup verification page reporting disabled delivery and disabling its request button.
- Exact symptom: loading the shared mail configuration reported `environment=production`, `mail_mode=disabled`, `sender_configured=no`, and `Email delivery is disabled. Configure an explicit local capture or PHP mail transport.`
- Confirmed cause: `storage/local-config.php` is missing from the active application. The former `econsave/storage/local-config.php` is also absent in the current workspace, and none of the mail environment overrides is set. The configured defaults therefore intentionally disable delivery before any token or transport operation.
- Impact: pending customer registrations cannot receive signup links or finish account creation. Correct-password login resumes the blocked verification page.
- Troubleshooting: reproduced the exact message with `php -r` loading `app/config/config.php` and `app/core/mail.php`; checked both configuration locations without printing private configuration; confirmed Git ignores the active private configuration and capture directory.
- Recovery: recreate the documented private localhost development configuration at the active storage path, then validate configuration and the real signup/token flow using isolated data. Local capture does not deliver to an external mailbox.
- Verified outcome: the same shared-mail probe now reports `environment=development`, `mail_mode=local`, `sender_configured=yes`, and `mail_problem=none`. The installed Apache verification page shows an enabled request button and the development-capture explanation without the disabled-delivery alert. All 87 customer-feature checks passed against disposable databases, including capture, signup activation, expiry, replay prevention, resends, pending-login resumption and later login. The private configuration URL returns HTTP 404, and anonymous outbox access redirects to login.
- Prevention: document paths relative to the current repository root and explicitly preserve private runtime configuration when changing the application directory. Configure and verify a real transport separately when external mailbox delivery is required.
