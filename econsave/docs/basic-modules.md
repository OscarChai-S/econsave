# Section 4.3: Basic Modules and Functions

The assignment's Member role is `customer` (Customer) in the application. Existing vendor and staff workflows remain available.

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

The harness uses a temporary PHP server, two randomly named verification databases, generated accounts/uploads and an in-memory SMTP capture bound to loopback. It compares migration `007` against a fresh install and exercises the real HTTP/application/database flows. Cleanup removes its databases, sessions, temporary server and tracked uploads. The installed application database and Apache configuration remain unchanged by the harness.

Checks include role/ownership denials, invalid member IDs, prepared member search, invalid profile fields, disguised/oversized uploads, private image access, replacement/removal, simulated database failure, CSRF, product creation/update/search/archive/photo, vendor/staff access, cart quantities/totals, checkout/stock/order records, member/admin order access, password updates, captured reset delivery, expired/reused links, invalidation of other links and sessions, unknown/suspended-account responses, throttling, and transport failure.

Verified on **November 3, 2026**: all **64 acceptance checks passed**, along with PHP syntax checks for **71 files**, Node syntax validation and `git diff --check`. Apache smoke checks returned 200 for login/recovery, redirected anonymous member-detail access to login, and returned 404 for private storage and application configuration paths. Temporary verification databases and tracked uploads were removed. These checks do not claim external mailbox delivery or a manual browser layout review.

The harness requires Node.js, Windows PHP with native SMTP transport (`sendmail_path` unset), `mysqli`/`fileinfo`, and local MySQL permissions to create/drop its temporary databases. `ECONSAVE_PHP` overrides the PHP executable. `ECONSAVE_DB_HOST`, `ECONSAVE_DB_USER` and `ECONSAVE_DB_PASS` can override the default local connection. The harness chooses its own database names.

## Remaining deployment settings

Real password-reset email requires the store's authorized sender, canonical HTTPS URL and a working PHP mail transport. It remains disabled by default; local capture demonstrates the complete recovery flow without proving delivery to an external mailbox. Follow [password-recovery.md](password-recovery.md) and confirm real receipt before enabling deployed recovery.

PHP needs write access to `storage/profile-photos/`, and the web document root must serve only `public/`. Back up photo storage together with the database. The verified local runtime already has `fileinfo`; GD is not required.

No payment integration is required for Section 4.3. Verification uses the existing cash-on-delivery selection and takes no payment. Existing optional features are preserved.

## Manual review

Use the [40-case manual verification guide](manual-verification.md) for prerequisites, role-specific steps, expected results, upload and recovery failure cases, cleanup and a results log. The manual log starts as Not run; the automated acceptance results above do not replace reviewer execution.
