# Basic modules: manual verification

For the revised account rules and new account-specific acceptance cases, use [account-system.md](account-system.md). The legacy email-format login cases below apply to customer email identifiers; privileged users now require usernames. Vendor requests use the public `/vendor/apply` page without requiring login or a customer account, followed by administrator provisioning.

Use this checklist to review the profile-photo, administrator member-detail and password-recovery changes, together with the existing Section 4.3 shopping flows. The assignment's **Member** role is called **Customer** in this application.

These are instructions for a human reviewer. All manual cases start as **Not run**; automated acceptance results do not mark them as passed.

## Preparation and evidence

1. Use a disposable local installation with Apache and MySQL running. Serve only `econsave/public/` and route `/econsave/...` through its front controller. The examples below use `http://localhost/econsave`; substitute your configured base URL.
2. Follow [database setup](../database/README.md). For an existing database with migrations 001–006, inspect `users` and apply migration `007_add_profile_photo.sql` once if `profile_photo` is absent. Apply `008_add_persistent_carts.sql` for account cart storage. A fresh setup already contains both.
3. Confirm PHP has `pdo_mysql` and `fileinfo`, permits uploads, and can write `storage/profile-photos/`. For boundary tests, allow requests larger than 2 MiB in PHP's `upload_max_filesize` and `post_max_size` so the application can receive the test file.
4. Prepare separate browser profiles for Customer A, Customer B, Admin, Staff, Vendor and a signed-out guest. Two tabs in the same browser profile share a login and cannot demonstrate cross-user access. A second independently authenticated Customer A session is needed for password-invalidation tests.
5. Use disposable accounts and addresses. Example customer identifiers are `customer.a@example.test` and `customer.b@example.test`; names must contain letters, and mobiles must be valid Malaysian numbers such as `0123456789`. Choose unique test passwords containing upper-case and lower-case letters and a digit, with 8–72 characters. Obtain staff/admin credentials from your local test setup rather than publishing them.
6. Prepare valid small JPG, PNG and WebP images; a different replacement image; an empty file; a text file renamed `.png`; a GIF or SVG; a genuine image larger than 2 MiB; a 5,000 × 100 image; and a 4,096 × 4,096 image compressed below 2 MiB. The last two isolate the side-length and total-pixel limits.
7. Record the numeric Customer A and Customer B IDs from Admin → Users → Details. Record test product/order IDs as they are created. Prefix test products with a unique run label so they can be found and removed afterward.
8. For email cases, configure a loopback SMTP capture and the **web PHP runtime** using [password recovery setup](password-recovery.md). Set the three documented recovery environment variables and restart that runtime. SMTP capture contents and reset links stay private.
9. Run failure injection, database edits and mail-transport changes only in the disposable environment. Schedule T35 after other recovery cases because the limit is shared by requester IP, even across different email addresses. Wait an hour or use a new disposable verification database between recovery batches if necessary.

Use browser developer tools with **Preserve log** to inspect redirects and status codes. An anonymous request can show a final 200 login page after an initial 302; inspect the original response. For tampering cases, edit a hidden form input before submitting, or resend your own captured request with a request editor. Record the original status, visible result and relevant state after refreshing.

For each case, record **Pass**, **Fail** or **Blocked**, the browser/viewport, and a short observation or issue reference in the results table. Record screenshots without passwords, reset links, cookies or real personal data.

| Coverage | Cases |
| --- | --- |
| Installation and private storage | T01–T03 |
| Authentication, profile and password changes | T04–T08 |
| Profile-photo lifecycle and access control | T09–T18 |
| Administrator member maintenance | T19–T22 |
| Products, cart and orders | T23–T27 |
| Password recovery and mail configuration | T28–T37 |
| Browser interaction, role regression and help fallback | T38–T40 |

## Installation and authentication

### T01 — Fresh database setup

**Precondition:** A new disposable database installation, separate from any existing data.

**Steps:** Import `database/setup/econsave.sql` once. Import optional demo seeds if needed. Inspect the `users` table in phpMyAdmin, then open Home, Shop, login and recovery.

**Expected:** `users.profile_photo` exists as nullable `VARCHAR(80)`. Existing setup tables, products and categories exist; public pages load without SQL errors. Do not run migration 007 after this fresh setup.

### T02 — Upgrade preserves existing accounts

**Precondition:** A separate database containing the schema through migration 006, with a known customer, product and order; `profile_photo` is absent.

**Steps:** Record those rows and their counts. Import `007_add_profile_photo.sql` once. Inspect the column and sign in with the existing customer.

**Expected:** The new column exists and is `NULL` for existing accounts. Existing credentials, products and orders remain usable, and the customer initially has an initials avatar. Repeating the migration is not required or supported.

### T03 — Public routing keeps application files private

**Steps:** Open `/auth/login`, then request `/storage/README.md`, `/storage/profile-photos/`, `/app/config/config.php` and `/scripts/check-reset-mail.php` under the application base URL.

**Expected:** Login works. The other paths return 404 without showing configuration, storage listings, script output or source. A profile photo is accessible only through the authenticated photo endpoint described in T14.

### T04 — Customer registration and validation

**Steps:** Open Create account. Submit a name of `1`, malformed email, invalid mobile, weak password and mismatched confirmation. Correct the fields and submit Customer A's signup. Before confirming email, check that no matching user or verification-token row exists in the disposable database, try logging in and opening My account, and try an invalid or expired signup link. Confirm a fresh signup link through the disposable environment's configured mail capture, then log in. Inspect the account in Admin → Users. Try registering the now-confirmed username or email again. Change the customer email using the current password, log out and log in again, and continue to checkout with a cart and delivery address.

**Expected:** Invalid inputs show field errors and create no account. Valid signup stages expiring details in private storage, opens signup email verification and creates neither a database account nor an authenticated customer session. Failed delivery, invalid links and expired links create no database account. A correct login before confirmation resumes an unexpired signup. Confirming a valid link creates exactly one active, verified **Customer**; repeated use fails. Confirmed usernames/emails cannot be registered again. Later logins, email changes and checkout do not request or send another verification. The account has no photo; public registration does not offer Admin or Staff.

### T05 — Login and logout

**Steps:** Try Customer A's email with an incorrect password, then the correct password. Open My account. Log out, then request `/account` directly.

**Expected:** Incorrect credentials show an error without authentication. Correct credentials open the customer's destination. After logout, `/account` redirects to login and does not expose the previous profile.

### T06 — Administrator details require the correct role

**Steps:** Request `/admin/user/<CUSTOMER_A_ID>` as a guest, Customer B, Staff, Vendor and Admin. As Admin, also request `/admin/user/0`, `/admin/user/invalid` and a positive numeric ID confirmed not to exist.

**Expected:** Guest: 302 to login. Customer, Staff and Vendor: 403 without member details. Admin: 200 for the existing member; invalid/missing IDs: 404.

### T07 — Profile edits persist and validate

**Steps:** As Customer A, change the full name and mobile in My account → Profile and save. Refresh and inspect the account menu and Admin → Users → Details. Repeat with a one-character name and mobile `bad`.

**Expected:** Valid edits persist and appear in both views. Invalid values show field errors and leave stored values unchanged. Email and role cannot be changed through this form.

### T08 — Changing a password verifies the current password

**Precondition:** Customer A is logged in through two separate browser profiles.

**Steps:** Submit a wrong current password, a weak new password, and mismatched confirmation in separate attempts. Then submit the correct current password and a valid matching new password. Refresh the second session's `/account`. After logging out of the updated session, try the old and new passwords.

**Expected:** Failed attempts preserve the password. A successful change leaves the initiating session usable, redirects the earlier independent session to login on its next protected request, rejects the old password and accepts the new one.

## Profile photos

### T09 — Upload each supported image format

**Steps:** As Customer A, upload a small valid JPG from My account → Profile photo. Check the account avatar, header account menu, and the customer's Admin → Users row and Details page. Repeat with PNG and WebP, refreshing the other browser profile after each change.

**Expected:** Each image saves and renders in all four locations. The confirmation says “Profile photo saved.” The upload persists after logging out and back in.

### T10 — Replacing a photo cleans up its old file

**Precondition:** Customer A has a photo. Record its generated filename from the disposable database or private storage directory.

**Steps:** Upload a visibly different valid image and refresh both customer/admin views. Inspect the private directory and `users.profile_photo`.

**Expected:** The reference changes to a new generated filename, all views show the replacement, the new file exists, and the previous file has been deleted. No other user's reference or file changes.

### T11 — Removing a photo restores initials

**Steps:** With a saved photo, select Remove photo and refresh the customer and administrator views. Inspect the stored reference and previous file. Upload another valid image afterward.

**Expected:** “Profile photo removed.” appears; `profile_photo` becomes `NULL`; the previous file is deleted; initials render in each location. The Remove photo button disappears until another photo is uploaded.

### T12 — Missing, disguised and unsupported uploads are rejected

**Steps:** Submit Upload photo with no file. Repeat with an empty file, text renamed `.png`, and GIF or SVG; use the file dialog's all-files option if the browser hides unsupported types.

**Expected:** No-file submission asks for a photo. Empty files fail size validation; disguised or unsupported files fail image validation. The existing photo/reference remains unchanged and no new stored file remains.

### T13 — File-size and pixel limits are enforced

**Steps:** Upload a genuine image larger than 2,097,152 bytes. Separately upload the under-2-MiB 5,000 × 100 image, then the under-2-MiB 4,096 × 4,096 image. Finally upload a valid small image.

**Expected:** The first upload is rejected for size; the second for a side exceeding 4,096 pixels; the third for exceeding 16,000,000 pixels even though each side meets the limit. The previous photo survives each failure, and a valid small image still succeeds. If PHP rejects the request before it reaches the app, record the runtime limit and repeat after adjusting the disposable runtime.

### T14 — Only the photo owner and administrators can read it

**Precondition:** Customer A has an uploaded photo.

**Steps:** Request `/account/photo/<CUSTOMER_A_ID>` in each role's separate browser profile. As the owner, inspect the image response headers. Try an invalid ID, an absent user, and a user without a photo.

**Expected:** Owner and Admin: 200 with the image. Customer B, Staff and Vendor: 404. Guest: 302 to login. Invalid, absent and photo-less targets: 404 for an authenticated requester. Successful responses use the actual image MIME type, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store` and an inline `profile.jpg`, `profile.png` or `profile.webp` filename.

### T15 — CSRF and forged ownership fields

**Steps:** As Customer A, replace the photo form's hidden `csrf` value with `invalid` and submit an upload; reload and repeat for removal. Reload to obtain a valid token, add a hidden `id` field containing Customer B's ID, and upload a valid image.

**Expected:** Invalid-token submissions return 403 and change neither file nor database state. With a valid token, only Customer A's photo changes; the extra target ID does not change Customer B.

### T16 — Original filenames never select the storage path

**Steps:** Make a copy of a valid PNG and rename it `untrusted.php`. Upload it using the all-files option. Inspect the database reference and private directory. Separately try a text file renamed `.png` as in T12.

**Expected:** The genuine image can be accepted based on image content. It receives a 32-character lowercase hexadecimal basename and `.png`, never the submitted extension. Its original filename does not become a storage path, and it is served as an image without executing code. The disguised text file is rejected.

### T17 — A failed database save preserves the previous photo

**Precondition:** Disposable database only; Customer A has a saved photo. Record its reference and the directory contents. Replace `123` below with that customer's numeric ID and select the disposable database in phpMyAdmin.

Create this temporary trigger in phpMyAdmin:

```sql
DELIMITER //
CREATE TRIGGER qa_manual_photo_failure
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    IF NEW.id = 123 AND NOT (NEW.profile_photo <=> OLD.profile_photo) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Manual verification rejection';
    END IF;
END//
DELIMITER ;
```

**Steps:** Upload a replacement image as Customer A. Check the old photo, database reference and directory. Remove the trigger immediately afterward, including when the test fails:

```sql
DROP TRIGGER IF EXISTS qa_manual_photo_failure;
```

**Expected:** The page says the previous photo has been kept. The old reference and file survive; the rejected new file does not remain. After removing the trigger, replacement works again. This test requires permission to create triggers; otherwise mark it Blocked and reference the automated failure-path check.

### T18 — Missing stored files have a safe fallback

**Precondition:** Disposable installation and a known uploaded photo.

**Steps:** Temporarily rename only Customer A's generated photo file within private storage, without editing its database reference. Refresh My account, the menu and Admin → Users, and request `/account/photo/<CUSTOMER_A_ID>`. Restore the original file name.

**Expected:** Avatars fall back to initials, the image endpoint returns 404, and no local path or PHP warning appears in the page. Restoring the file restores the photo.

## Administrator member maintenance

### T19 — Search, role filters and detail navigation

**Steps:** As Admin, open Users; search by Customer A's full name and email in separate attempts. Select Customers and then All. Select both the customer's linked name and Details. Finally search for `' OR 1=1 --`.

**Expected:** Name/email queries find the intended user; the role filter remains consistent; both entry points open that user's details. The SQL-like query is treated as text and shows no matches in the prepared dataset, without broadening results or producing a SQL error.

### T20 — Member details handle empty data

**Precondition:** Customer B has no saved addresses or orders.

**Steps:** Open Customer B's details as Admin and inspect the page and its HTML source.

**Expected:** Contact information, role, status and joined date are correct; initials render if no photo exists. “No saved addresses.” and “No orders yet.” appear. The page does not contain password hashes or reset tokens.

### T21 — Member details show populated data and recent orders

**Precondition:** Complete T26 first. For the five-order limit, place six disposable orders for Customer A and record their numbers.

**Steps:** Open Customer A's details as Admin. Compare the contact/photo, saved addresses and delivery-address marker with My account. Inspect recent orders and follow an order link.

**Expected:** The correct member's data appears; recent orders show the latest five, with accurate numbers, dates, item counts, totals and statuses. The order link opens the same order in administrator context. No other customer's addresses/orders are included.

### T22 — Suspension and vendor details remain usable

**Steps:** As Admin, suspend Customer B from Users with a clear test reason. Open their details and refresh a previously logged-in Customer B session. Reactivate the account and log in again. Also open an existing Vendor's details.

**Expected:** Details show the suspended status and reason; the suspended session loses protected access and login is rejected. Reactivation restores login. Vendor details show store name and SSM registration information. Restore the account to active after the test.

## Product, cart and order regression

### T23 — Vendor creates a product with a photo

**Steps:** As Vendor, use My products → Add product. Try a blank name, invalid price and negative stock, then correct the form with a unique test name, a category, price RM4.25, stock 10, a supported unit and a valid product image. Submit the product for review. As Staff, approve it.

**Expected:** Invalid values show errors and do not create a listing. The valid product belongs to the vendor and appears in the administrator list, then in the storefront after approval with its price, stock and image. Product uploads continue using their existing public product-image flow; they do not become private profile photos.

### T24 — Product edits, search and permissions

**Steps:** Edit the test product's name/description as its Vendor and submit for review; approve it as Staff. Find it through Admin product search and Shop search, then inspect its detail page. As Admin and Customer B, request `/sell` and `/sell/edit/<TEST_PRODUCT_ID>` directly and attempt a POST. As an unrelated Vendor, request the edit URL.

**Expected:** The edited data persists in the appropriate views. Administrators and customers receive 403 from selling routes; the unrelated vendor cannot edit the product. Administrator pages have no selling links or main header navigation, and sections have no shared back strip. Administrators can still remove products through Products → Remove. No unauthorized edit changes the listing.

### T25 — Cart quantities and totals

**Steps:** As Customer A with an empty basket, add one test product, change its quantity to two and save. Confirm the cart badge and cart description show one item. Add the same product again and confirm it still has one row and the badge still shows one. Add a different product from the same category and confirm the badge, description and row count become two. Remove that second product and restore the first product's quantity to two. Refresh, log out, then log back in as Customer A. Check the saved basket from another browser too. Log out and sign in as Customer B to check account isolation, then return to Customer A. Try a quantity above available stock, review the adjustment, then restore quantity two before continuing.

**Expected:** Each product ID appears once, and the badge counts unique products regardless of quantity or category. The final saved basket contains one product with quantity two and subtotal RM8.50. Delivery is RM5.00 below RM100, so the total is RM13.50. Refresh, logout/login and another browser retain the saved valid quantity and unique product count for Customer A. The logged-out visitor and Customer B cannot see Customer A's basket. Excess quantities cannot be ordered without stock validation/review. Saving a basket does not deduct stock.

### T26 — Checkout, member history and administrator order access

**Precondition:** Customer A's basket has two RM4.25 items and no other products; initial stock is 10.

**Steps**

1. Save a valid delivery address if needed. Open checkout and confirm that the only scheduling control is the Delivery date picker. Select Cash on delivery.
2. Clear the date and submit. Resend the checkout request with a date later than the last date offered in the calendar, keeping the other fields valid. After each attempt, verify that checkout shows the “Choose an available delivery date.” error, My orders has no new entry, and the basket and stock are unchanged.
3. Return to checkout, select and record an offered date, and place the order. Record its number, then inspect My orders, its detail page, Admin → Orders and the product stock. Request the same order detail URL as Customer B.

**Expected:** One order is created with quantity two, subtotal RM8.50, delivery RM5.00 and total RM13.50. Under Requested delivery, the order detail shows the selected date with no time. Stock becomes eight and the basket clears, including after logout/login. The member and Admin see the order; Customer B receives 404. No payment provider is called.

### T27 — Archiving preserves historical orders

**Precondition:** T26 has created an order for the test product.

**Steps:** As Admin, remove/archive the test product from product management. Search for it in Shop, then open the previously recorded order as its customer and Admin.

**Expected:** The product is archived and disappears from live shopping results. Historical order items, recorded price, quantity and totals remain readable.

## Password recovery

### T28 — Disabled email offers an account-help path

**Steps:** In the disposable web runtime, leave `ECONSAVE_RESET_MAIL_ENABLED` unset or set to `0` and restart. Open `/auth/forgot`. Run `C:\xampp\php\php.exe econsave/scripts/check-reset-mail.php` from the repository root with the same disabled CLI environment.

**Expected:** The page explains that email resets are unavailable and links to account help. The CLI exits 1 and identifies the missing enable setting. No reset email is sent. Restore the configured mail environment before subsequent enabled-mail cases.

### T29 — Configuration probe reaches a controlled capture

**Precondition:** Loopback capture is running. Configure the web and CLI runtime as described in [password-recovery.md](password-recovery.md), including an authorized test sender and the canonical local application URL.

**Steps:** Run the CLI probe without a recipient, then with a controlled capture recipient. Inspect the capture. In the disposable database, compare the reset-token row count before and after the probe.

**Expected:** The first invocation validates configuration and explicitly says transport is untested. The recipient invocation is actually captured with subject “Econsave reset-mail configuration probe”; no password-reset token is created. `mail()` acceptance alone does not count as receipt. On Windows native SMTP, leave `sendmail_path` unset; do not force it to an empty value.

### T30 — A reset request delivers a usable, private link

**Steps:** Request a reset for active Customer A and inspect the captured email privately. Open its link in a separate browser profile and inspect the address bar and network responses. In the disposable database, inspect only that customer's reset record.

**Expected:** The public response begins “If an eligible account matches”. The captured message uses the configured canonical URL. The token-bearing URL redirects to `/auth/reset` without the token in the address bar, the reset form opens, and the page sends `Referrer-Policy: no-referrer`. The database stores a hash rather than the raw token and an expiry about 30 minutes after creation. Do not paste the token, capture or hash into PR evidence.

### T31 — Reset password validation and CSRF

**Precondition:** T30 opened an unexpired link.

**Steps:** Submit a weak password, then mismatched confirmation. Submit a valid matching password with the hidden CSRF value changed to `invalid`. Reload, retain a valid token and continue with T32.

**Expected:** Weak/mismatched entries show field errors without changing the password or consuming the link. Invalid CSRF returns 403 and leaves the account unchanged.

### T32 — Successful reset consumes links and invalidates sessions

**Precondition:** Customer A has two independent authenticated sessions. Request two fresh reset emails at least 60 seconds apart and retain their links privately.

**Steps:** Use the first link and save a valid new password. Refresh `/account` in both earlier sessions. Try the old and new passwords in fresh login attempts. Reopen the used link and the second unused link in fresh browser profiles.

**Expected:** Reset redirects to login. Both older authenticated sessions must log in again on their next protected request; only the new password succeeds. Both retained links are rejected as expired/already used, including the unused second link.

### T33 — Expired and malformed links fail

**Steps:** Request a fresh Customer A reset link and wait over 30 minutes. Alternatively, in the disposable database only, set that customer's test token's `expires_at` to a UTC time in the past using phpMyAdmin. Open the link. Separately open `/auth/reset?token=invalid` and `/auth/reset` in fresh guest profiles.

**Expected:** An expired, malformed or missing link offers recovery rather than allowing a password change. The existing password remains valid. Do not change the host clock to simulate expiry.

### T34 — Unknown and suspended accounts have generic responses

**Precondition:** Enabled, working capture; request limit has not been reached. Customer B is temporarily suspended through Admin → Users.

**Steps:** Request recovery for an email confirmed absent from the disposable database, then for suspended Customer B. Compare the visible response with an eligible customer's request and inspect the capture.

**Expected:** Each syntactically valid request uses the same generic confirmation rather than disclosing whether the account exists or is suspended. Neither absent nor suspended accounts receive a reset email. Reactivate Customer B afterward.

### T35 — The sixth hourly recovery request is throttled

**Precondition:** A fresh disposable verification database or no recovery attempts from this requester/email within the previous hour.

**Steps:** Request recovery, then immediately submit the same email in a new browser session. Send four further valid requests from the original requester using different email addresses. Try one more request with another email address.

**Expected:** The repeated email returns HTTP 429 with `Retry-After: 60`. The first five accepted requests show the generic response. The next one returns HTTP 429 with `Retry-After: 3600`. Neither throttled request creates a token or sends a message. Requests for unknown accounts also count toward the hourly limit. Run this case last among normal mail tests or use an isolated recovery dataset.

### T36 — Mail submission failure invalidates the new link

**Precondition:** Disposable mail runtime, no throttle in effect. Keep the valid recovery configuration but stop its loopback SMTP capture or direct that runtime to a closed loopback port.

**Steps:** Request recovery for Customer A. Inspect the latest test token's `used_at` and the PHP error log. Restore the capture/transport and request another reset after the 60-second cooldown.

**Expected:** The public response remains generic. The failed submission's token has been consumed, and the log records a transport diagnostic without the account email, raw token or reset URL. After transport restoration, actual capture succeeds again.

### T37 — Invalid canonical mail settings are rejected

**Steps:** In a temporary CLI environment, run the probe with recovery enabled but an invalid sender, then with a valid sender and `ECONSAVE_PUBLIC_URL=http://example.test/econsave`. Also test an origin containing embedded credentials, a query or a fragment. Restore the normal environment afterward.

**Expected:** Each invalid configuration exits 1 with a useful configuration error and sends no email. A non-loopback HTTP origin is rejected; valid HTTPS and local loopback HTTP remain eligible when the other required settings are correct. The web runtime must be restarted if its own environment was changed.

## Browser, role and support regression

### T38 — Browser layout, keyboard and feedback

**Steps:** At 390 px and 1,440 px widths, inspect My account, the header menu, Admin → Users, member details and recovery. Use Tab/Enter/Space to reach and operate controls. Submit a photo error, and open/close the account menu with keyboard and Escape.

**Expected:** Photo controls and text remain readable; avatars render without stretching; the menu, forms and detail links are keyboard reachable; validation is visible; focus is visible and returns appropriately when the menu closes. A wide data table may scroll within its wrapper without forcing the whole page sideways. Record browser/version and any layout or assistive-technology gaps; automated HTTP checks do not prove these outcomes.

### T39 — Existing staff and vendor access still works

**Steps:** Sign in as Staff and Vendor separately. Open each role's dashboard and existing navigation destinations. Open My account and upload/remove a disposable photo for each. Retry Customer A's private photo and administrator member-detail URLs.

**Expected:** Existing role dashboards and permitted workflows remain usable. Each role can manage its own photo but receives 404 for another user's photo and 403 for administrator member details. Restore any fixture photos afterward.

### T40 — Account help remains available without recovery email

**Precondition:** Email recovery is disabled as in T28.

**Steps:** Follow Get account help from recovery. Submit a valid disposable account-help request with a message of 20–2,000 characters. As Admin, open the Support inbox and find the request. As a customer, request the inbox URL directly.

**Expected:** The help request is saved and visible only in the administrator inbox; a non-admin receives 403. Submitting a request does not reset a password or grant access. An administrator must verify identity before giving account assistance.

## Results log

Run date: November 24, 2026 (SGT) · Commit: `f37d696` at setup, with selected in-progress changes copied into the disposable fixture · Reviewer: Codex

Base URL / disposable database: `http://127.0.0.1:19816/econsave` · `econsave_qa16_20261124` with separate `_upgrade` and `_throttle` schemas · Browser: Chrome 158.0.8127.37 · PHP: 8.3.36 · Apache: 2.4.65 · MariaDB: 10.11.16

Chrome opened Home, Shop, login, and recovery at the default 1521 × 742 viewport. Subsequent Chrome checks used 1440 × 900. Role tabs used distinct Apache virtual hosts and PHP session-cookie names on loopback to isolate sessions. Status codes came from the disposable Apache access log. PowerShell and the MariaDB CLI supplied supplementary evidence.

[Browser sign-off tracking (#16)](https://github.com/OscarChai-S/econsave/issues/16) covers the remaining cases. Chrome rejected local file selection because the extension lacked file URL access. Windows browser control then ended the session when it could not verify the active URL during native-picker fallback. No extension settings changed. The isolated Apache, SMTP capture, files, and three test schemas were removed after the run.

| Case | Result | Observation / evidence / issue |
| --- | --- | --- |
| T01 | Pass | Chrome 1521 × 742 + MariaDB CLI. A single fresh setup import created nullable `VARCHAR(80)` `users.profile_photo`, 18 tables, six categories, and 18 products. Home, Shop, login, and recovery rendered with HTTP 200. |
| T02 | Blocked | Chrome 1521 × 742 + MariaDB CLI. A current-schema copy with `profile_photo` removed preserved 4 users, 18 products, and order `QA16-LEGACY` after 007. Customer login and the order link in My account worked. The surrogate still included later migrations, so the actual through-006 installation remains unverified. |
| T03 | Pass | Chrome 1440 × 900 + Apache log. Login returned 200. All four specified paths returned 404 with a not-found page. The authenticated photo route remains tracked in T14. |
| T04 | Blocked | Chrome 1440 × 900 + MariaDB CLI and loopback SMTP. Invalid inputs were flagged. Staging left zero matching users and zero token rows. My account redirected to login, pending login returned to signup, and the captured link created one active verified Customer with no photo. Duplicate/reuse, expiry, changed-email login, and checkout assertions remain open. |
| T05 | Pass | Chrome 1440 × 900. Wrong credentials showed the login error. Correct credentials opened My account. Logout and the next direct `/account` request each returned 302 to login. Repeated the same sequence by HTTP after refreshing the concurrent login-security edit. |
| T06 | Pass | Chrome 1440 × 900 + Apache log. Customer A ID 7 returned 302 as guest, 403 as Customer B, Staff, and Vendor, and 200 as Admin. Admin requests for `0`, `invalid`, and confirmed absent ID `99999` returned 404. |
| T07 | Blocked | Chrome 1440 × 900 + MariaDB CLI. The invalid submission showed separate name and mobile errors. The database kept the original fields. The valid-field interactions did not produce an observed POST, so save, reload, and Admin display remain open. |
| T08 | Blocked | Chrome 1440 × 900. Password controls were visible. The browser run ended before invalid, valid, and independent-session checks. |
| T09 | Blocked | Chrome 1440 × 900. The JPG file chooser opened, then Chrome denied file selection. JPG, PNG, WebP, avatar locations, and persistence remain open. |
| T10 | Blocked | Chrome 1440 × 900. No saved source photo after T09; replacement and old-file cleanup remain open. |
| T11 | Blocked | Chrome 1440 × 900. No saved source photo after T09; removal and initials restoration remain open. |
| T12 | Blocked | Chrome 1440 × 900. Empty, disguised, and GIF fixtures existed; Chrome denied file selection before these cases, and the no-file submission remains open. |
| T13 | Blocked | Chrome 1440 × 900. PHP allowed 16 MiB uploads and 20 MiB POSTs. The 3,149,595-byte PNG and both dimension fixtures were prepared; file selection blocked submission. |
| T14 | Blocked | Chrome 1440 × 900. Role sessions were available. The upload blocker prevented a saved-photo fixture, and photo-specific statuses and headers remain open. |
| T15 | Blocked | Chrome 1440 × 900. Photo selection failed before invalid-token and extra-owner-field submissions. |
| T16 | Blocked | Chrome 1440 × 900. Genuine PNG with `.php` suffix and disguised-text fixtures were prepared; Chrome denied file selection. |
| T17 | Blocked | Chrome 1440 × 900. Photo selection failed before the saved-photo precondition. No trigger was installed. |
| T18 | Blocked | Chrome 1440 × 900. No saved photo was available to rename after T09. |
| T19 | Blocked | Chrome 1440 × 900. Users rendered the customer row, role filters, linked name, and Details link. Details opened ID 7. Name/email search, filter changes, linked-name navigation, and literal search remain open. |
| T20 | Blocked | Chrome 1440 × 900. Customer B ID 5 appeared active in Users. Details, empty-state messages, and page-source inspection remain open. |
| T21 | Blocked | Chrome 1440 × 900. The six-order fixture depends on T26, which was not reached. No recent-order limit or address comparison was performed. |
| T22 | Blocked | Chrome 1440 × 900. Customer B and Vendor sessions opened. Suspension, reactivation, and vendor details remain open. |
| T23 | Blocked | Chrome 1440 × 900. Vendor and Staff dashboards opened. Product validation, image selection, creation, and approval were not reached. |
| T24 | Blocked | Chrome 1440 × 900. No reviewed test product after T23. Product edits, search, permissions, and removal remain open. |
| T25 | Blocked | Chrome 1440 × 900. No RM4.25 test listing after T23. Quantity, totals, cart persistence, and isolation remain open. |
| T26 | Blocked | Chrome 1440 × 900. No eligible two-item test basket after T25. Date validation, order placement, totals, stock, and access checks remain open. |
| T27 | Blocked | Chrome 1440 × 900. No T26 order existed to check after archiving its product. |
| T28 | Pass | PowerShell and disposable Apache HTTP response, no browser viewport. Disabled mode displayed the unavailable message and administrator account-help link. The CLI exited 1 with an explicit disabled-delivery diagnostic. |
| T29 | Pass | PowerShell + loopback SMTP capture, no browser viewport. The no-recipient probe reported transport untested. The recipient probe was captured with the expected subject. Reset-token rows stayed at 0. |
| T30 | Blocked | Chrome 1440 × 900. Enabled recovery form rendered and T29 confirmed transport. No reset request or reset link was exercised before browser control ended. |
| T31 | Blocked | Chrome 1440 × 900. No T30 link existed for validation and CSRF submissions. |
| T32 | Blocked | Chrome 1440 × 900. No pair of captured reset links or independent Customer A sessions was established. |
| T33 | Blocked | Chrome 1440 × 900. No reset link was generated to expire, and malformed/missing reset-link navigation remains open. |
| T34 | Blocked | Chrome 1440 × 900. Capture was available, but the ineligible-account submissions and suspension were not reached. |
| T35 | Blocked | Chrome 1440 × 900. A separate fresh throttle schema was prepared. The six browser requests were not reached. |
| T36 | Blocked | Chrome 1440 × 900. A separate host was configured for a closed SMTP port. The browser submission, token invalidation, and restoration checks were not reached. |
| T37 | Pass | PowerShell + capture counts, no browser viewport. Bad sender, non-loopback HTTP, credentials in URL, query, and fragment each exited 1. Valid HTTPS and loopback HTTP each exited 0 on configuration-only invocations. Capture count stayed unchanged. |
| T38 | Blocked | Chrome 1440 × 900. Account, menu, Users, details, and recovery rendered. The 390 px viewport, keyboard and focus sequence, photo error, and page overflow checks remain open. |
| T39 | Blocked | Chrome 1440 × 900. Staff and Vendor dashboards rendered. Both received 403 on the Admin member-detail route in T06. Navigation, own photo lifecycle, and the Customer A photo denial remain open. |
| T40 | Blocked | The disabled recovery HTTP response exposed administrator account help. Browser submission, inbox visibility, and customer denial remain open. |

## Cleanup and review completion

Remove the T17 trigger if it was created. Restore any renamed photo, account status and mail settings. Remove disposable photos through My account, archive the test product, and resolve the test help request. Restore/discard the dedicated manual-test database using your test-environment process if removing test accounts/orders is required; do not run cleanup SQL against a shared installation. Delete private SMTP captures and sign out all test profiles.

Reviewers should record Pass/Fail/Blocked for applicable cases and explain any skipped installation variant or unavailable mail/trigger capability. External mailbox delivery, payment integration and a full screen-reader assessment are separate checks.

## Automated companion

From the repository root:

```powershell
node econsave/scripts/verify-basic-modules.mjs
```

On November 3, 2026, PR preparation reran this command successfully: **64 acceptance checks passed**, using isolated MySQL databases and loopback SMTP with no external mail. PHP syntax checks passed for **71 files**, and Node syntax checks passed for the application JavaScript and acceptance harness. The complete staged diff is also checked before publishing.

The harness exercises real HTTP/database flows, including a failed photo database update, role/ownership denials, product/cart/order operations, reset expiry/single-use/session invalidation, throttling and actual capture delivery. It cleans up its temporary databases, server, sessions and tracked uploads. This evidence supplements the manual cases; the results table above remains unexecuted until a reviewer completes it.
