# Account identities, provisioning and recovery

Customer verification and shared mail extend these account rules. See [customer-features.md](customer-features.md) for migration 011, explicit local capture, signup-only email verification and temporary login blocking. Username-only privileged login and administrator recovery authorization remain in force. The historical verification results below describe the earlier account-system release.

| Role | Creation | Login | Recovery |
| --- | --- | --- | --- |
| Customer | Public registration: username, full name, email, mobile and password; one email confirmation completes signup | Username or customer email, plus password | Stored customer email and single-use token; administrator review when email is unavailable |
| Vendor | Public business application without login or customer registration; an administrator creates the vendor account after review | Username and password only | Administrator-reviewed request and temporary-password handoff |
| Staff | Authorized administrator provisions the account | Username and password only | Administrator-reviewed reset |
| Admin | Authorized administrator provisions the account | Username and password only | Another administrator, explicitly configured owner email, or local owner CLI |

Usernames are distinct from profile full names. They are trimmed/lowercased, have 3–32 ASCII characters, start with a letter, and then permit letters, digits, dots, underscores and hyphens. They cannot contain `@`. MySQL enforces case-insensitive uniqueness across all roles. Identifiers containing `@` search customers only, even if an old privileged row still has an email value.

Full name and mobile remain profile/contact fields. Privileged accounts have optional `contact_email` metadata; a real mailbox is not required. Passwords retain PHP hashing and the existing 8–72-byte upper-case/lower-case/number policy.

Public customer signup saves no user account to the database until a valid email link is confirmed. Unconfirmed details and hashes are held in expiring private filesystem storage. Failed delivery or verification creates no account; successful confirmation saves one active, verified customer. Existing pending accounts from earlier versions can still finish their original verification flow.

## Upgrade an existing installation

Start the existing XAMPP services, confirm migrations through `009`, and avoid concurrent account editing. From the repository root:

```powershell
C:\xampp\php\php.exe econsave/scripts/upgrade-accounts.php
C:\xampp\php\php.exe econsave/scripts/upgrade-accounts.php --apply
```

The first command is read-only preflight. The second backs up the database and profile photos to a private temporary directory before applying `010`; retain the printed backup location privately. `ECONSAVE_MYSQLDUMP` can select another installed dump executable. Existing database environment overrides remain supported.

Existing accounts receive `user_<ID>` usernames. The new column initially has no names, so distinct primary keys guarantee collision-free backfill. IDs, roles, password hashes, full names, mobiles, photos and existing shopping/vendor relationships are preserved. Privileged emails move to contact metadata. Outstanding reset links are consumed during cutover.

The SQL migration is apply-once. The CLI detects an installed migration and makes no further changes. A partial migration is reported for inspection rather than overwriting assigned usernames. For interrupted backfill, retain assigned names and resolve any remaining collision with `user_<ID>_1`, `_2`, etc., within 32 characters, before enforcing the unique index and `NOT NULL`. Complete only missing statements.

Fresh installations use the updated setup snapshot, without applying migrations afterward. Never reimport setup over an existing installation.

Optional fresh demo seeds use `demo_customer`, `demo_vendor`, `demo_staff` and `demo_admin`. These are preprovisioned classroom fixtures using the existing fixture password in the seed file, without claiming mailbox ownership. Upgraded demo users keep their `user_<ID>` names and passwords; seed reimport is not an upgrade.

## Vendor applications

Anyone can open **Become a vendor** from the guest settings menu, login page or customer registration page. The dedicated `/vendor/apply` page accepts store/SSM/contact details without a login or customer account. Applicants request administrator handoff or verified contact email. Submission creates only an application; it never creates a customer or vendor account.

Guests are redirected to `/vendor/application` after submission. Access is tied to their server-side browser session; an application reference or submitted ID does not grant access from another session. Guests can check the decision, withdraw a submitted application, or revise and resubmit a rejected/withdrawn application while retaining the same record and audit history. The status page explains the session limit and provides a reference for support if the session is lost.

Signed-in customers can still apply from **My account → Apply to sell**. Their existing account stays a customer, and application access remains linked to that account. One application is retained per customer and normalized SSM number. Different guests can apply without sharing a customer identity.

Existing installations require `database/migrations/012_allow_guest_vendor_applications.sql` after `010`. This makes the applicant customer ID nullable while preserving its foreign key and unique index, all existing records, and business-number uniqueness. It is safe to repeat. The fresh setup already includes the nullable column.

Guest submissions and resubmissions are limited to five successful requests per connection per hour. The database stores a hash of the requester address, so opening a new session or withdrawing an application does not reset the limit. Blocked requests create no application and send no administrator notification.

Administrators open **Vendor applications**, verify the business/contact, choose a unique vendor username and confirm their own password. Approval creates a separate vendor account in the same transaction as the locked application decision and audit event. Repeated/concurrent approvals cannot create another account.

Run `node econsave/scripts/verify-vendor-applications.mjs` for disposable database and HTTP checks covering anonymous submission, validation, CSRF, account/role injection, duplicate businesses, session isolation, withdrawal/resubmission, administrator rejection/approval, replayed approval, and existing customer applications. The harness removes only its own temporary database and sessions.

Existing pending vendors are legacy registrations, reviewed on **Vendors**. Approval activates that same user ID. New public registration cannot create a vendor account.

## Internal credentials

**Users → Add staff or admin** requires administrator reauthentication. The server generates a random temporary password, stores only its hash, and sets a 24-hour expiry and mandatory change.

Administrator handoff displays credentials once in the immediate response with `Cache-Control: no-store`. Passwords are not stored in flash messages, sessions, application logs, browser storage or audit records. Lost credentials must be replaced.

Direct member resets include a submission guard bound to the target's current password hash and the administrator session. Credential changes consume that guard under the target lock; refreshing/replaying an old reset cannot rotate a password again.

Email handoff requires configured transport and explicit confirmation of the recipient through an established contact. Sending occurs after the account transaction commits. Transport acceptance is not proof of receipt. If submission fails, the saved account remains restricted and the immediate response permits verified handoff; account creation is not repeated.

Temporary login allows password change and logout only. Operational POSTs are denied. The new password must differ from the temporary/current password; changing it consumes outstanding reset links and ends the restricted login. The owner then logs in normally. Password-hash fingerprints invalidate old authenticated sessions after changes/resets.

Guest baskets/Favorites are held separately during a privileged or temporary login. They return after logout/password change and merge only into a customer account after a normal login. Privileged sessions never persist guest shopping items to their account.

Customer/vendor identities cannot be changed through the staff/admin role dialog. Staff/admin changes require administrator reauthentication. Self-suspension/demotion and removal of the last active administrator are blocked. Recovery never removes suspension.

## Email configuration and recovery

| Variable | Meaning |
| --- | --- |
| `ECONSAVE_RESET_MAIL_ENABLED` | Set `1` after configuring PHP mail |
| `ECONSAVE_MAIL_MODE` | Explicit `disabled`, `local`, `gmail` or `php`; overrides private configuration |
| `ECONSAVE_GMAIL_USERNAME` | Gmail sending account; overrides the private Gmail file |
| `ECONSAVE_GMAIL_APP_PASSWORD` | Google App Password; configure privately through [Gmail setup](gmail-email.md) |
| `ECONSAVE_MAIL_FROM` | Authorized system sender; can be the administrator email if the transport permits it |
| `ECONSAVE_PUBLIC_URL` | Canonical HTTPS application URL; HTTP is permitted only on loopback |
| `ECONSAVE_ADMIN_NOTIFICATION_EMAIL` | Optional destination for application/support/access-request notifications |
| `ECONSAVE_OWNER_ADMIN_ID` | Explicit database ID of the owner administrator |
| `ECONSAVE_OWNER_RECOVERY_EMAIL` | Owner-controlled destination configured by the local operator |

The sender, notification destination and owner destination may share an address, but have separate authority. Notifications link to the protected inbox without credentials or recovery tokens. Submitted contact information is not automatically trusted. Transport details remain in [password-recovery.md](password-recovery.md).

Customers use **Forgot your password**. Tokens are hashed, expire after 30 minutes and are single-use. Successful recovery consumes all account links. The existing five-per-email/requester-per-hour limit, canonical URL and `Referrer-Policy: no-referrer` remain. Consumption rechecks current customer role, email and suspension under a transaction lock.

Vendor/staff users open **Request administrator account help**, provide a username/description and optional contacts, and arrange verification without requiring a mailbox. Known, absent and suspended names receive generic responses. Requests are limited to five per username/requester per hour.

Administrators review **Account access requests**, verify through established onboarding contacts or in person, record the outcome without secrets, confirm their own password, and issue temporary credentials for handoff. A username, shared mailbox, submitted contact or support request is not identity proof. Completed/rejected requests cannot be replayed. Protected member details also offer an audited manual reset.

Owner email recovery sends only to the configured destination for the configured active administrator, regardless of request-supplied addresses/usernames. It uses a separate token purpose and never enables email login. Another authorized administrator can also review/reset that account.

For local sole-owner recovery, an operator with trusted server access can run:

```powershell
$env:ECONSAVE_OWNER_ADMIN_ID = '<existing owner administrator ID>'
C:\xampp\php\php.exe econsave/scripts/recover-admin.php
```

The CLI asks for the displayed username as confirmation, commits an audited temporary reset and prints the credential once. Do not redirect, capture or publish that output. It refuses web execution, missing configuration, wrong confirmation and inactive/non-admin targets. It does not remove suspension or infer an owner from public input.

## Coursework demonstration and verification

Use administrator handoff for placeholder privileged contacts. The shared mail component supports Gmail with private credentials and optional local development capture, with administrator-only outbox access on loopback. Regression harnesses use loopback SMTP. `.test` addresses are not externally deliverable; capture demonstrates the application flow without proving external ownership. See [customer-features.md](customer-features.md) for capture and [gmail-email.md](gmail-email.md) for real inbox setup. No real sending credentials are included.

```powershell
node econsave/scripts/verify-basic-modules.mjs
node econsave/scripts/verify-cart-persistence.mjs
node econsave/scripts/verify-favorites.mjs
```

The basic harness includes `account-checks.mjs`: migration/fresh-schema parity, legacy backfill, role injection, username collisions, privileged email denial, applications/replayed approvals, preserved customer history, temporary-password restrictions/expiry, verified handoff/email, protected resets, managed throttling and owner recovery. Existing customer expiry/reuse/session checks remain. Verification databases, messages and credentials are temporary; no external email is sent.

For a visual review, add `--browser` to pause at the printed loopback URL for up to five minutes. Use the fixture password in `Client.login` and the printed role usernames. Press Enter to continue remaining tests and cleanup. Do not use the installed database for disposable fixtures.

## Verified implementation: November 6, 2026

The completed implementation passed **209 basic-module checks**, **22 cart-persistence checks** and **41 Favorites checks**, totaling **272 acceptance checks**. These include the guest-draft preservation and direct-reset replay regressions. PHP syntax checks passed for all **92 PHP files**; JavaScript syntax checks, **19 stylesheet-encoding checks** and the focused application/documentation whitespace check also passed.

Browser inspection covered the installed desktop login and registration/account-help screens at a 390-pixel phone width. Registration has no role selector, and the inspected phone screens had no horizontal document overflow. The temporary viewport was restored. Automated verification used disposable databases and loopback SMTP; no external email was sent, and all acceptance databases and tracked fixtures were removed.

Migration `010` was applied to the existing local installation after the database and profile-photo backup completed. All four account IDs, roles, passwords and relationships were preserved. Their usernames are `user_1` (customer), `user_2` (vendor), `user_3` (staff) and `user_4` (admin). A subsequent upgrade preflight reported the migration already installed and made no changes.

The installed Apache smoke check returned HTTP 200 for login, customer recovery and administrator-help request pages. Anonymous access to administrator account maintenance redirected to login; application configuration and private photo-storage paths returned HTTP 404. A final read-only database check confirmed four installed accounts and no remaining acceptance databases.

External email and owner email recovery remain disabled until an authorized sender, transport and explicit owner destination are configured. Loopback capture verifies application behavior without claiming external mailbox delivery.
