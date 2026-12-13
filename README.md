## Last Commited, 10 Nov 2026, 08:15 AM

# Requirements

For customer email verification, product galleries, PDF confirmations, reviews and login blocking, see [customer feature setup](econsave/docs/customer-features.md). Existing databases use the additive migration-011 upgrade script; do not reimport the setup snapshot. For real inbox delivery, follow [Gmail setup](docs/gmail-email.md) and enter the sending address and Google App Password through the local helper. The selected Gmail transport needs these private credentials before it can send.

- Download **XAMPP**

# Environment

Move **econsave** folder to `C:\xampp\htdocs\econsave`

# How to use

1. Open XAMPP Control Panel
2. Start **Apache** & **MySQL**
3. Open `http://localhost/phpmyadmin`
4. For a new database, import `econsave/database/setup/econsave.sql` **once**. Optionally import `econsave/database/seeds/demo_users.sql` afterward for test accounts.
5. Open `http://localhost/econsave/` to view the website

## Install Econsave as an app

Open the storefront in Chrome or Edge and use the browser's install menu. In Safari on iPhone, choose **Share → Add to Home Screen** and enable **Open as Web App** if offered. In Safari on Mac, choose **File → Add to Dock**.

For phone testing, serve `public/` at `/econsave/` on an HTTPS staging host reachable by the phone. Set `ECONSAVE_PUBLIC_URL` to that address for account emails. Verify that `/econsave/manifest.json` returns `200` with `application/json`. Shopping and checkout require a connection to the server. See the [PWA feasibility and verification notes](docs/pwa-feasibility.md).

# Database files

| Folder                            | Purpose                                          |
| --------------------------------- | ------------------------------------------------ |
| `econsave/database/setup/`      | Complete database setup for a fresh installation |
| `econsave/database/seeds/`      | Optional demo accounts and test data             |
| `econsave/database/migrations/` | Numbered updates for existing databases          |

If you already have a database, use only the migrations it needs. The current setup file already includes migrations `001` through `012`; do not import them after a fresh setup.

See the [database instructions](econsave/database/README.md) for migration prerequisites and future updates.

See the [Section 4.3 checklist and verification](econsave/docs/basic-modules.md) for the implemented basic modules and the reproducible local acceptance command.

Use the [detailed manual verification cases](econsave/docs/manual-verification.md) to review installation, profile photos, member administration, password recovery and the product/cart/order flows. The guide includes prerequisites, expected results and a results log.

# Storefront and account recovery

Public registration creates customers only and saves the account to the database only after successful email confirmation. Unconfirmed details are staged in expiring private storage; failed delivery or verification creates no account. Later logins, email changes, checkout and customer reviews do not require email verification. Customers log in with a username or customer email; vendors, staff and administrators use usernames only. Anyone can open **Become a vendor** at `/vendor/apply` and submit business/contact details without logging in or creating a customer account. An administrator creates the vendor account after review. Staff/admin accounts are created internally. Generated credentials expire after 24 hours and require a first-login password change. See [account setup, recovery and demonstration](docs/account-system.md).

For an existing database with account migration `010`, apply `econsave/database/migrations/012_allow_guest_vendor_applications.sql` to enable guest vendor requests. It preserves existing applications and accounts and is safe to repeat. Guests can view, withdraw or revise their application in the same browser session. Run `node econsave/scripts/verify-vendor-applications.mjs` for isolated submission, privacy, review and provisioning checks.

For an existing installation through `009`, run `C:\xampp\php\php.exe econsave/scripts/upgrade-accounts.php` for preflight, then add `--apply` to back up the database/photos and apply `010`. Existing accounts receive `user_<ID>` usernames with their passwords and relationships preserved. Fresh demo seeds use `demo_customer`, `demo_vendor`, `demo_staff` and `demo_admin`. Configure the owner administrator ID and owner-controlled recovery address explicitly when those recovery paths are needed.

For an existing database with migrations `001`–`004`, apply `005_add_support_and_password_recovery.sql`, `006_add_product_information.sql` and `007_add_profile_photo.sql` in order. Apply `007` once only when `users.profile_photo` is absent. These preserve existing accounts, products and orders.

The Help page saves requests to the administrator's Support inbox, including when email recovery is unavailable. Administrators must verify identity before helping with account access; a help request never grants access by itself.

Password reset email uses the same configured transport as signup verification. For Gmail, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\configure-gmail.ps1` from the repository root; credentials are entered locally through a hidden prompt and saved outside version control. Set `ECONSAVE_PUBLIC_URL` to the canonical public application URL and use HTTPS outside localhost. Restart Apache after changing its environment; private Gmail-file changes apply on the next request. Reset tokens are hashed in the database, expire after 30 minutes, and are consumed once; successful reset invalidates other reset links and existing authenticated sessions when they next refresh. Test delivery with a controlled mailbox before enabling this in a deployed environment.

See [password recovery setup and verification](econsave/docs/password-recovery.md) for XAMPP, local SMTP capture, the CLI configuration probe and deployment settings. Failed transport submissions invalidate their reset token and emit a diagnostic without email addresses or reset links.

After registering, open **My account → Profile photo** to upload, replace or remove your photo. This one feature covers both profile and member photo uploads. Photos appear in My account, the account menu, and administrator user lists/details. They are private to the owner and administrators. PHP needs the `fileinfo` extension and write access to `econsave/storage/profile-photos`; storage must remain outside the public document root.

Administrators can search/filter **Admin console → Users**, then select a name or **Details** to see contact information, account status, saved delivery addresses and recent orders. The assignment's Member role is named **Customer** in this application. Vendor and staff roles retain their existing access.

The document root must point to `econsave/public`, with `/econsave` routed to `public/index.php?url=...` for non-file paths. Moving the whole application into `htdocs` without this mapping is insufficient and exposes private application directories. Database connection defaults remain XAMPP-compatible; deployments and isolated checks can override `ECONSAVE_DB_HOST`, `ECONSAVE_DB_NAME`, `ECONSAVE_DB_USER` and `ECONSAVE_DB_PASS`.

Keep the stylesheet's `@charset "UTF-8";` declaration first and use CSS Unicode escapes for generated icons. Run `node econsave/scripts/verify-stylesheet-encoding.mjs` to check arrows, checkmarks and warnings under both UTF-8 and Windows-1252 decoding. For a browser reproduction, run the same command with `--serve` and open the printed loopback URL; its page deliberately uses Windows-1252 while loading the real stylesheet.

Existing sessions created before password-fingerprint checks were introduced need to log in again after this upgrade.

Customer carts are saved to their account after every change and restored when they log in again, including from another browser. Guest items merge into the saved cart at login, up to 99 of each product. Apply `database/migrations/008_add_persistent_carts.sql` to existing databases before using this feature; it is safe to repeat. Existing signed-in session carts are saved on their next request. Logout hides the account cart while retaining its saved items. Prices and stock are checked again when the cart is viewed and at checkout; saving a cart does not hold inventory. A successful order clears the saved cart in the same transaction as the order and stock changes.

Run `node econsave/scripts/verify-cart-persistence.mjs` for isolated HTTP/database checks of saved carts, logout/login, account isolation, guest merging, existing sessions and checkout rollback.

Open **Cart** with the cart icon in the header or **Favorites** with the heart icon. Both shortcuts stay visible on phones and show separate counts of distinct products. Use the heart on a product card to save it. A filled heart means the product is in Favorites. Tap it again to remove it. Saving a product leaves cart quantities and stock unchanged. Adding a favorite to the cart keeps it in Favorites. Unavailable products remain visible in Favorites and can still be removed.

Apply `database/migrations/009_add_favorites.sql` before deploying Favorites to an existing database; it is safe to repeat. Customer favorites are saved to the account and restored across browsers. Guest favorites stay in their session and merge into their customer account on login. Logging out hides the account's favorites. Run `node econsave/scripts/verify-favorites.mjs` for isolated migration, HTTP, account-isolation and cart-independence checks.

At checkout, choose an available delivery date using the calendar and select a payment method. Delivery time selection has been removed to simplify checkout; the requested date is saved with the order. The store team handles fulfilment.

Product brand, origin, ingredients/allergens and storage fields are optional seller-supplied facts and follow the existing listing-review rules. Upload genuine product photographs through Sell. Uploaded photos take priority. Products from the starter catalogue use the bundled images when their IDs and names match. Other products without photos use their product icon or a shopping cart. Supplier fields remain available to sellers and reviewers.
