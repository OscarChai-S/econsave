# Customer features and local demonstration

The high-priority additions extend the existing PHP/MySQL application. Carts and Favorites reuse migrations 008/009, their AJAX controls and account isolation.

## Upgrade and prerequisites

Do not import the fresh setup over an existing database. After account migration 010, run:

```powershell
C:\xampp\php\php.exe econsave/scripts/upgrade-customer-features.php
C:\xampp\php\php.exe econsave/scripts/upgrade-customer-features.php --apply
```

The apply command backs up the database privately, applies additive migration **011**, and checks that account IDs, usernames, roles, password hashes and shopping relationships were preserved. It refuses a partial migration rather than guessing. Existing product images are backfilled into `product_images`; files and profile photos are untouched. Existing classroom customers are explicitly preverified to preserve demonstration access. New registrations start unverified. Fresh installations use `database/setup/econsave.sql` and optional compatible seeds.

Migration 012 belongs to the separately implemented public vendor-application flow. Migration 011 does not change vendor provisioning or recovery authorization.

PHP requires pdo_mysql, fileinfo and mbstring. Product photos do not require GD. Configure `upload_max_filesize=2M`, `post_max_size=16M`, and `max_file_uploads` of at least 6 for a full six-photo submission. Oversized requests can be rejected by PHP before the application reads them.

PDFs reuse TCPDF already installed with XAMPP/phpMyAdmin, including its bundled DejaVu Sans fonts. The application discovers this relative to the loaded PHP configuration. On another server, install TCPDF with its dependencies and fonts and set `ECONSAVE_TCPDF_PATH` to its trusted absolute `tcpdf.php` path (or `tcpdf_path` in private local configuration). No remote PDF service is used. A missing library produces HTTP 503 with a useful return link, rather than a counterfeit PDF.

## Email delivery and local capture

All recovery, verification, internal credential handoff and account notifications use `app/core/mail.php`. Nothing is sent externally by default.

For real inbox delivery through Gmail, follow [Gmail setup](gmail-email.md). The local helper securely prompts for a sending address and Google App Password, then saves private configuration that selects Gmail on the next web request. Missing credentials and failed submissions never create a new customer database account.

Run commands from the repository root. For an optional localhost demonstration using private capture, create this file at `storage/local-config.php`, alongside `storage/.gitignore`:

```php
<?php
return [
    'environment' => 'development',
    'mail_mode' => 'local',
    'mail_from' => 'support@econsave.test',
];
```

This file is private and ignored by Git, so pulling or moving the application does not restore it. When changing the application directory, preserve this configuration in the active application's `storage` directory. Delivery defaults to disabled when no private file or environment setting selects a mode. A Gmail setup file takes precedence over this file; an explicit `ECONSAVE_MAIL_MODE=local` overrides both for a capture-only demonstration. Reload the signup verification page after restoring configuration, then request a new verification email; an earlier failed request did not send a link.

This explicit mode captures messages as JSON outside the public document root. It permits only loopback requests and a loopback canonical application URL. The file is ignored by Git. An administrator can open **Dashboard → Test email capture** (`/admin/outbox`); customers and other roles cannot access it. Follow **Open captured token flow** in a separate browser/session when demonstrating customer ownership flows. Verification links require a confirmation POST so email previews do not consume them. Recovery links retain the existing password-reset flow.

Placeholder `.test` addresses are appropriate. Clicking a captured link proves the application's token flow, not ownership of a real mailbox. Captured messages contain sensitive links: keep storage private and delete obsolete messages using trusted local filesystem access. The UI shows the latest 50; no public outbox endpoint exists. `ECONSAVE_MAIL_OUTBOX` can select another private directory for isolated testing.

Environment variables override local settings: `ECONSAVE_ENV`, `ECONSAVE_MAIL_MODE`, `ECONSAVE_MAIL_FROM`. Delivery modes are `disabled`, `local`, `gmail` and `php`. `ECONSAVE_PUBLIC_URL` remains the canonical application URL. Existing `ECONSAVE_RESET_MAIL_ENABLED=1` selects PHP mail when no private or environment mode is given.

Gmail mode uses authenticated SMTP with mandatory TLS and the configured Gmail account as sender. Alternatively, explicitly select `php` and configure PHP's approved transport and an authorized sender. Both modes require a canonical HTTPS URL outside loopback. The configured administrator address can be the sender/support address; it never proves a customer's ownership or enables privileged email login. Transport acceptance is not proof of receipt. Failed submissions invalidate their tokens. No fallback switches failed real delivery into local capture. Automated tests send only to local capture/loopback SMTP.

## Customer email verification

Email verification is required only during customer account creation. New signup submissions do **not** insert a user or verification token into the database. Validated details, a password hash and a verification-token hash are staged in private `storage/pending-registrations/pending.json`; the submitted password and raw token are not stored there. PHP needs write access to this private directory. `ECONSAVE_REGISTRATION_STORAGE` can select a separate private directory, including for isolated tests. Pending signup details expire after one hour without a successful resend and are pruned on the next staging operation.

Confirming a valid signup link creates one active, verified customer in a database transaction and removes the temporary details. Invalid, expired, replayed or CSRF-rejected links create no account. Disabled delivery, failed submission and unavailable staging storage show a signup error without saving a user. Database or audit failures roll back account creation and leave the valid link available for retry. Concurrent username/email claims remain protected by the database's unique constraints. No schema migration is needed for this change.

Unconfirmed signup does not create an authenticated customer session. A correct-password login can resume an unexpired staged signup; usernames and customer emails share its login-blocking counter. Later logins, checkout and review submission do not request email verification. Existing active accounts retain access, including those without an earlier verification timestamp. Existing pending database accounts created by older versions retain their legacy verification flow; this change does not delete existing records. Privileged accounts continue username-only login without email verification or a required mailbox.

The signup verification page supports resending the link and correcting the signup email using the current password. Logging in to an unfinished registration returns to this page. Open **My account → Manage email** after signup to change an email using the current password. Later changes preserve the completed signup verification and invalidate old verification and recovery links without sending another verification email. Tokens contain 32 random bytes, are stored only as SHA-256 hashes, expire after 30 minutes, and are single-use. Issuing a replacement revokes the earlier signup link. A private storage lock serializes staging and confirmation, while the database transaction creates the verified customer and records the audit event together.

New signups, resends and pending email corrections share a 60-second cooldown per signup draft or destination email, with a maximum of five verification requests per hour per draft, email or requester address. Failed mail submissions count toward these limits. Public link results and submission notices do not reveal account existence. Missing transport settings are shown on the signup verification page. Active accounts cannot issue or consume signup verification links.

## Saved cart and Favorites

Customer cart rows are unique by customer/product. Guest quantities merge by addition on normal customer login, capped at 99; unavailable products are ignored and incoming quantities are bounded by current stock. The cart displays fresh prices and stock, preserves quantity drafts, and clears saved rows in the successful order transaction. Logout/account switches remove the previous customer's session cart. Privileged/temporary logins preserve guest drafts separately.

Checkout locks products in ID order and rechecks current price, live status, stock and total before taking stock and saving item snapshots. A concurrent change returns a review-cart error instead of charging a stale price.

Guests and customers can open **Cart** (`/cart`) and **Favorites** (`/favorites`) directly from the header. The cart and heart icons have screen-reader labels and stay visible when the mobile menu is closed. Each icon shows its own count of distinct products and highlights its own page. Checkout keeps Cart selected. The account's My Favorites link remains available.

Hearts on product cards add and remove favorites. Each product can appear in Favorites once per customer. Adding a favorite to the cart leaves it saved. Both counts update without a page reload when JavaScript is enabled. Archived products stay recognizable in Favorites with an unavailable state. The same customer ownership and role restrictions apply to both pages.

## Product photos

Vendors edit their own products; administrators edit house listings, preserving the existing account/approval rules. Add up to six JPG/PNG/WebP photos, each at most 2 MB, 6,000 pixels per side and 24 megapixels. The server checks actual uploaded files, independent detected MIME/type, dimensions and generated filenames. Client filenames never determine stored paths. Profile photos remain in their separate protected storage.

The edit form supports multiple uploads, cover selection, numbered ordering and removal in one save. The cover leads the ordering and remains compatible with `products.image`. Updates lock the product, check the image revision, and save metadata/gallery together. Failed saves clean only their new unreferenced files. Removal checks both image tables and cover references before unlinking a generated product filename. Legacy files outside the generated filename convention are retained conservatively.

Any vendor imagery change sends a live listing back for staff listing approval. A stock-only edit retains live status. The detail page uses simple keyboard-accessible thumbnail links, progressively enhanced by JavaScript; links still open the image without JavaScript.

## PDF order confirmations

The order detail page links to `/order/document/<order number>`. The owning customer, staff and administrators can download it; other customers/vendors cannot. Authentication and required-password-change guards remain in force. Responses are private/no-store.

The genuine PDF uses saved item names/prices/quantities, delivery details, delivery fee and total. Current product edits cannot change historical values. Payments remain simulated, so documents clearly say **Order confirmation — payment not recorded; not a paid receipt**, including delivered orders. No paid receipt or real payment is invented. Optional order emails are not needed for PDF downloads and are not enabled.

## Customer reviews

Customer reviews are distinct from staff **Listing approval**. A verified active customer with a delivered order containing the product can write one review per product, rated 1–5 with 3–2,000 characters. Repeated saves update that customer's existing row. Other submitted user IDs have no authority. Text is escaped on product and moderation pages; ratings are constrained in both application and database.

Visible reviews contribute to the average and count on listings/details. Details show 20 reviews per page. Owners can edit or withdraw their review. Hidden/withdrawn reviews remain hidden after owner edits; administrators restore visibility with a recorded reason, preventing moderation bypass through resubmission. Withdrawal keeps the unique row rather than letting an owner recreate a hidden review.

Administrators use **Customer reviews** to hide/restore with a reason and audit event. Staff listing approval never grants review-moderation authority. Moderation pages show 50 rows per page.

## Temporary login blocking

Three failed passwords in a five-minute window block the account for five minutes. Customer username and email resolve to the same internal counter; casing, another browser and switching identifiers do not evade it. Unknown identifiers also get counters and the same responses. An additional requester counter blocks after 30 failures.

Attempts and expiry use UTC and database row locks. Expiry permits a new attempt; successful password authentication clears counters. Blocking is bounded and never removes suspension or required-password-change rules. Privileged email is still not a valid identifier. Block events enter the existing security audit without passwords or tokens.

## Verification

Run the focused harness with disposable databases and explicit private local capture:

```powershell
node scripts/verify-customer-features.mjs
node scripts/verify-cart-persistence.mjs
node scripts/verify-favorites.mjs
node scripts/verify-basic-modules.mjs
node scripts/verify-vendor-applications.mjs
```

The focused harness checks migration/fresh-schema parity, token hash/expiry/replay/email changes/cooldown, unavailable transport, role authorization, persistent customer data, transactional photos, PDF content/access, delivered-purchase reviews/moderation, and shared-identifier lockout. It removes its own databases, session files, captured messages and uploads. Synthetic PDF evidence is retained under private `storage/verification`. Add `--browser` for a temporary manual browser checkpoint.

## Deferred account creation checked on November 10, 2026

The updated customer-feature harness passed **103 checks**, the basic/account harness passed **255 checks**, and the Gmail transport harness passed **15 checks** using disposable databases and private local capture or loopback SMTP. Coverage proves no user or database verification-token row exists before confirmation; disabled, unconfigured Gmail or failed mail, inaccessible staging storage, invalid/expired links, failed CSRF, database/audit rollback and conflicting username claims create no account. Successful confirmation creates one active verified customer and removes the temporary details. Retry, expiry cleanup, login blocking, existing account flows and password recovery also pass. Gmail coverage includes private setup, mandatory TLS, certificate verification and rejected credentials/messages. Real mailbox receipt still requires private credentials and a controlled inbox check; no external email was sent by these tests.

## Earlier signup-only verification checked on November 10, 2026

The updated customer-feature harness passed **87 checks**, and the basic/account harness passed **211 checks**. Coverage includes pending signup, resuming signup in another session, single-use activation, expired links and resend limits, correcting signup email, preserving the checkout destination and guest cart, later logins and email changes without verification, existing active customers without a verification timestamp, delivered-purchase reviews, recovery and role authorization. Both harnesses derive their temporary server mount from the current PHP `BASE_URL` configuration. These runs used disposable databases and private local capture or loopback SMTP; no external email was sent.

## Earlier feature verification on November 10, 2026

- **78 customer-feature acceptance checks passed**, including hourly verification limits, failed transport invalidation, revoked old-email links, failed image transaction cleanup, removal of shared/unshared files, review CSRF and verification eligibility, stale-price rejection and long order PDFs.
- **209 basic/account checks, 22 cart checks, 41 Favorites checks and 39 vendor-application checks passed**: **389 acceptance checks total** using isolated data and local capture/loopback SMTP. No external email was sent.
- Acceptance server URLs match the current `/web-based/econsave` deployment path. Navigation checks support both the supplied logo and the text fallback when the image is absent.
- All **107 PHP files** passed syntax validation. Application and acceptance JavaScript syntax passed. **19 stylesheet encoding checks** passed; the tracked diff whitespace check passed.
- PDF text/structure checks verified saved snapshots, unpaid wording, delivery and totals in a one-page confirmation and a **four-page order**, including repeating table headings and the last item. Rendered pages were inspected with Poppler; its local fallback-font diagnostics did not affect the embedded-font output.
- Browser checks covered email settings, gallery selection, the owner review form, seller photo controls and administrator moderation at **390 pixels**, and moderation at **1280 pixels**. Checked screens had no horizontal document overflow after the scoped seller table fix. The temporary viewport was restored and fixture tab closed.
- The mechanical design scan skips PHP templates and reported four pre-existing shared stylesheet warnings outside the changed rules. Those existing accents/transitions were preserved; rendered evidence covers the changed PHP screens.
- Installed Apache returned HTTP 200 for shop, product detail and login; private local configuration returned 404 and anonymous outbox access redirected to login. Migration preflight reported 011 already installed; the working database retained four accounts. No disposable customer-feature databases remained after cleanup.

Synthetic evidence lives at `storage/verification/customer-features-confirmation.pdf`, `customer-features-multipage.pdf`, and customer-review phone/desktop screenshots. To recheck PDF content with a Python runtime containing `pypdf`, run `python scripts/verify-order-documents.py storage/verification`. Running these relative commands assumes the `econsave` directory as the working directory.
