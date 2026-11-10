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

PHP requires mysqli, fileinfo and mbstring. Product photos do not require GD. Configure `upload_max_filesize=2M`, `post_max_size=16M`, and `max_file_uploads` of at least 6 for a full six-photo submission. Oversized requests can be rejected by PHP before the application reads them.

PDFs reuse TCPDF already installed with XAMPP/phpMyAdmin, including its bundled DejaVu Sans fonts. The application discovers this relative to the loaded PHP configuration. On another server, install TCPDF with its dependencies and fonts and set `ECONSAVE_TCPDF_PATH` to its trusted absolute `tcpdf.php` path (or `tcpdf_path` in private local configuration). No remote PDF service is used. A missing library produces HTTP 503 with a useful return link, rather than a counterfeit PDF.

## Explicit local email mode

All recovery, verification, internal credential handoff and account notifications use `app/core/mail.php`. Nothing is sent externally by default.

For the installed localhost coursework demonstration, create this private file at `econsave/storage/local-config.php`:

```php
<?php
return [
    'environment' => 'development',
    'mail_mode' => 'local',
    'mail_from' => 'support@econsave.test',
];
```

This explicit mode captures messages as JSON outside the public document root. It permits only loopback requests and a loopback canonical application URL. The file is ignored by Git. An administrator can open **Dashboard → Test email capture** (`/admin/outbox`); customers and other roles cannot access it. Follow **Open captured token flow** in a separate browser/session when demonstrating customer ownership flows. Verification links require a confirmation POST so email previews do not consume them. Recovery links retain the existing password-reset flow.

Placeholder `.test` addresses are appropriate. Clicking a captured link proves the application's token flow, not ownership of a real mailbox. Captured messages contain sensitive links: keep storage private and delete obsolete messages using trusted local filesystem access. The UI shows the latest 50; no public outbox endpoint exists. `ECONSAVE_MAIL_OUTBOX` can select another private directory for isolated testing.

Environment variables override local settings: `ECONSAVE_ENV`, `ECONSAVE_MAIL_MODE`, `ECONSAVE_MAIL_FROM`. Delivery modes are `disabled`, `local` and `php`. `ECONSAVE_PUBLIC_URL` remains the canonical application URL. Existing `ECONSAVE_RESET_MAIL_ENABLED=1` selects PHP mail when no explicit mode is given.

For real delivery, explicitly select `php`, configure PHP's approved transport, an authorized sender and a canonical HTTPS URL. The configured administrator address can be the sender/support address; it never proves a customer's ownership or enables privileged email login. Transport acceptance is not proof of receipt. Failed submissions invalidate their tokens. No fallback switches failed real delivery into local capture. This task's tests send only to local capture/loopback SMTP.

## Customer email verification

Email verification is required only during customer account creation. New registrations have customer status `pending` and open the signup verification page without creating an authenticated customer session. Confirming the signup link activates the account; later logins, checkout and review submission do not request email verification. Existing active accounts retain access, including those without an earlier verification timestamp. Privileged accounts continue username-only login without email verification or a required mailbox.

The signup verification page supports resending the link and correcting the signup email using the current password. Logging in to an unfinished registration returns to this page. Open **My account → Manage email** after signup to change an email using the current password. Later changes preserve the completed signup verification and invalidate old verification and recovery links without sending another verification email. Tokens contain 32 random bytes, are stored only as SHA-256 hashes, expire after 30 minutes, and are single-use. Issuing a replacement consumes earlier verification links. Consumption locks the pending customer and token, rechecks role/status/email, activates the account and records an audit event.

Signup resends have a 60-second cooldown and at most five requests per customer/requester per hour. Public link results and submission notices do not reveal account existence. Missing transport settings are shown on the signup verification page. Active accounts cannot issue or consume signup verification links.

## Saved cart and Favorites

Customer cart rows are unique by customer/product. Guest quantities merge by addition on normal customer login, capped at 99; unavailable products are ignored and incoming quantities are bounded by current stock. The cart displays fresh prices and stock, preserves quantity drafts, and clears saved rows in the successful order transaction. Logout/account switches remove the previous customer's session cart. Privileged/temporary logins preserve guest drafts separately.

Checkout locks products in ID order and rechecks current price, live status, stock and total before taking stock and saving item snapshots. A concurrent change returns a review-cart error instead of charging a stale price.

Favorites are unique per customer/product. Existing product buttons, `/favorites`, AJAX updates and add-to-cart controls remain. Archived products stay recognizable in Favorites with an unavailable state. Customer ownership and privileged-role restrictions remain enforced by the original server handlers.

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

## Signup-only verification checked on November 10, 2026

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
