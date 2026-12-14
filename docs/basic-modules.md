# Section 4.3: Basic Modules and Functions

The assignment's Member role is `customer` (Customer) in the application. Existing vendor and staff workflows remain available.

The revised account system adds customer-only registration, unique usernames, username-only privileged login, separate vendor applications/accounts, temporary credentials and reviewed recovery. See [account-system.md](account-system.md). Earlier results below describe their dated baseline; the current basic harness also runs `scripts/account-checks.mjs`.

| Basic module | Implementation and demonstration |
| --- | --- |
| Security | Register/log in/log out; Admin and Customer role checks; hashed passwords; password recovery with hashed, expiring, single-use links and authenticated-session invalidation |
| User Profile | My account: update name/mobile, change password after verifying the current password, upload/replace/remove a profile photo |
| Member Maintenance | Admin console → Users: search by name/email, filter Customers, open Details for contact/status/joined date, photo, delivery addresses and recent orders; members register through Create account and upload their photo in My account |
| Product Maintenance | Admin console → Products: listing/search; Add product and Edit for details/update/photo upload; Remove archives the listing while retaining historical order references |
| Shopping Cart | Shop: product listing/details/search; add and update cart quantities; save a delivery address and check out to create an order |
| Order Maintenance | My orders: member history/details; Admin console → Orders: administrator listing/details |

Profile uploads share one implementation for the User Profile and Member Maintenance entries. It accepts JPG/PNG/WebP up to 2 MB, 4,096 pixels per side and 16 megapixels, validates MIME/image headers, uses generated filenames in private storage, and requires authentication and CSRF verification. Owners and administrators can read the photo. Replacements/removals delete the previous file after the database commits. A failed database update keeps the old photo and removes the new upload.

Migration `007_add_profile_photo.sql` adds nullable `users.profile_photo`; the fresh-install schema includes it. It was applied to the existing local development database on **November 3, 2026**, after checking that the column was absent. No existing accounts, products or orders were replaced.

## Reproduce the verification

```powershell
node econsave/scripts/verify-basic-modules.mjs
```

The harness uses a temporary PHP server, randomly named verification databases, generated accounts/uploads and an in-memory SMTP capture bound to loopback. It compares the profile-photo and account migrations against a fresh install and exercises the real HTTP/application/database flows. Cleanup removes its databases, sessions, temporary server and tracked uploads. The installed application database and Apache configuration remain unchanged by the harness.

Checks include role/ownership denials, invalid member IDs, prepared member search, invalid profile fields, disguised/oversized uploads, private image access, replacement/removal, simulated database failure, CSRF, product creation/update/search/archive/photo, vendor/staff access, cart quantities/totals, checkout/stock/order records, member/admin order access, password updates, captured reset delivery, expired/reused links, invalidation of other links and sessions, unknown/suspended-account responses, throttling, and transport failure.

Verified on **November 3, 2026**: all **64 acceptance checks passed**, along with PHP syntax checks for **71 files**, Node syntax validation and `git diff --check`. Apache smoke checks returned 200 for login/recovery, redirected anonymous member-detail access to login, and returned 404 for private storage and application configuration paths. Temporary verification databases and tracked uploads were removed. These checks do not claim external mailbox delivery or a manual browser layout review.

The harness requires Node.js, Windows PHP with native SMTP transport (`sendmail_path` unset), `pdo_mysql`/`fileinfo`, and local MySQL permissions to create/drop its temporary databases. `ECONSAVE_PHP` overrides the PHP executable. `ECONSAVE_DB_HOST`, `ECONSAVE_DB_USER` and `ECONSAVE_DB_PASS` can override the default local connection. The harness chooses its own database names.

## Remaining deployment settings

Real password-reset email requires the store's authorized sender, canonical HTTPS URL and a working PHP mail transport. It remains disabled by default; local capture demonstrates the complete recovery flow without proving delivery to an external mailbox. Follow [password-recovery.md](password-recovery.md) and confirm real receipt before enabling deployed recovery.

PHP needs write access to `storage/profile-photos/`, and the web document root must serve only `public/`. Back up photo storage together with the database. The verified local runtime already has `fileinfo`; GD is not required.

No payment integration is required for Section 4.3. Verification uses the existing cash-on-delivery selection and takes no payment. Existing optional features are preserved.

## Manual review

Use the [40-case manual verification guide](manual-verification.md) for prerequisites, role-specific steps, expected results, upload and recovery failure cases, cleanup and a results log. The manual log starts as Not run; the automated acceptance results above do not replace reviewer execution.

## Role and interaction rules updated November 10, 2026

- Customers purchase products. Guests can prepare a cart and log in to check out. Vendor, staff and administrator accounts cannot access cart mutations, checkout or customer order history, even through direct requests.
- Vendors create and edit their own listings. Staff fulfil orders, review listings and adjust inventory; they cannot buy or sell. Administrators retain review/archive access but cannot create or edit products through selling routes, including Econsave house listings. Product removal uses the separate administrator moderation endpoint.
- The header has a visible Econsave text fallback when the optional logo is absent. The brand opens the appropriate role dashboard. Administrator headers omit the redundant main navigation and mobile menu toggle; console sections remain accessible in the sidebar. The shared parent/back strip is removed across sections.
- The administrator support inbox searches requester email, issue type and message text, with a separate issue-type filter for order, delivery, account and product requests. Open/resolved tabs, pagination and resolution preserve the active filters; clear filters keeps the selected status.
- Verification on November 10, 2026: the updated basic/account harness passed 246 checks with disposable MySQL data and loopback SMTP, including the support filter checks in `scripts/admin-support-checks.mjs`. All 19 stylesheet encoding checks passed. Browser checks at desktop and 390 pixels confirmed the simplified admin header, working search controls and no horizontal document overflow.
- Verification on November 10, 2026: the updated basic/account harness passed 246 checks with disposable MySQL data and loopback SMTP, including the support filter checks in `scripts/admin-support-checks.mjs`. All 19 stylesheet encoding checks passed. Browser checks at desktop and 390 pixels confirmed the simplified admin header, working search controls and no horizontal document overflow.
- Login, registration, account recovery, support and administrator account creation explain email-format problems, including a missing `@`, incomplete domain or embedded spaces. Authentication forms show an example and inline guidance.
- Cart quantities are whole numbers from 1 to 99, further limited by available stock. Wheel and keyboard changes update totals and save automatically. Decimal or malformed direct requests are rejected before any submitted quantities change; removing an item still works with an invalid draft.
- Checkout's order summary scrolls normally at desktop and phone widths. Long product names wrap without pushing amounts outside the summary.
- Inventory uses **Add stock** or **Remove stock** with a positive whole-unit quantity. An atomic database update applies the adjustment to the current total and prevents negative stock or totals above 99,999. Pending/rejected/archived products cannot bypass listing review through this endpoint. The old absolute `stock` form payload is rejected.

The existing acceptance command includes negative role checks, vendor-attribution tampering, invalid and mixed cart quantities, inventory boundaries and CSRF, checkout continuation after a role login, and navigation checks.

For an isolated browser session, run:

```powershell
node econsave/scripts/verify-basic-modules.mjs --browser
```

The harness prints its temporary loopback URL and synthetic account identifiers, then pauses before cleanup. Use the fixture password already defined in `Client.login` in the script. Press Enter in the terminal when finished; the session also expires after five minutes. Its static-file router serves only eligible public assets. This mode does not use the installed application database or send external email.

Verified on **November 6, 2026**: all **135 acceptance checks passed**, PHP syntax checks passed for the 76 current PHP files, JavaScript syntax checks passed, and the application/doc/test whitespace check passed. Browser checks covered actionable email errors, wheel autosave, decimal quantity feedback, checkout at desktop and 390-pixel phone widths, staff navigation and adding 3 units to an existing stock of 20. Checkout computed as non-sticky at both widths, with no phone document overflow. The temporary viewport was reset and all harness fixtures were cleaned up. The installed Apache login page also returned HTTP 200 with the new navigation and email guidance.

## Account-system verification completed November 6, 2026

After the account-system implementation, the current basic harness passed **209 checks**. The separate saved-cart and Favorites harnesses passed **22** and **41** checks respectively: **272 acceptance checks** in total. The account checks include username uniqueness, customer-only registration, privileged email-login denial, separate vendor provisioning, administrator reauthentication, temporary-password restrictions, reviewed recovery, owner recovery, direct-reset replay protection and guest-draft preservation.

All **92 PHP files** passed syntax checks. JavaScript syntax, **19 stylesheet-encoding checks** and focused whitespace validation also passed. Browser inspection confirmed the installed desktop login and 390-pixel registration/account-help layouts, including customer-only registration and no horizontal overflow on the inspected phone screens. Disposable databases, uploads, sessions and servers were cleaned up; no external email was sent. Installed Apache smoke checks passed, with four original accounts preserved after migration `010`. See [account-system.md](account-system.md) for the installed usernames, migration details and remaining external-mail configuration.
