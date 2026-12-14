# Database setup and updates

For the customer additions, use `php scripts/upgrade-customer-features.php` for preflight and add `--apply` for a private backup and additive migration 011. See [customer feature setup](../docs/customer-features.md) for verification policy, local email capture and PDF configuration. Migration 012 is the separate guest vendor-application update.

Use the folder that matches your task:

```text
database/
  setup/
    econsave.sql
  seeds/
    demo_users.sql
  migrations/
    001_add_vendor_roles.sql
    002_add_product_reviews.sql
    003_add_suspend_reason.sql
    004_add_addresses.sql
    005_add_support_and_password_recovery.sql
    006_add_product_information.sql
    007_add_profile_photo.sql
    008_add_persistent_carts.sql
    009_add_favorites.sql
    010_revise_account_identity_and_provisioning.sql
    011_add_customer_features.sql
    012_allow_guest_vendor_applications.sql
```

## Fresh installation

1. Start MySQL in XAMPP. Start Apache too if you are using phpMyAdmin.
2. In phpMyAdmin, open the Import tab and import `setup/econsave.sql`.
3. Optionally import `seeds/demo_users.sql` afterward to add the four test accounts and assign some starting products to the demo vendor.

The setup file creates `econsave_db`, its complete current tables, starting categories, and starting products. It already includes the changes in migrations `001` through `012`.

One import includes the following application tables:

| Table | Included requirements |
| --- | --- |
| `users` | Unique usernames; customer, vendor, staff and admin roles; hashed passwords and temporary-password restrictions; optional privileged contact email; vendor details; account status and suspension reasons; nullable profile photo |
| `addresses` | Saved delivery addresses and the default-address flag |
| `categories` | Category details, icons and home-page positions |
| `products` | Vendor/category links; stock and pricing; images; review status and notes; brand, origin, ingredients and storage information |
| `cart_items` | Saved quantities per account and product, with automatic cleanup when an account or product is deleted |
| `favorite_items` | Unique favorite products per account, without quantities; automatic cleanup when an account or product is deleted |
| `email_verification_tokens` | Legacy pending-customer verification links and resend limits; new signups stage hashes privately outside the database until confirmation creates the user |
| `login_attempts` | Persistent account/requester failure counters and temporary block expiry |
| `product_images` | Ordered product gallery with compatibility cover in `products.image` |
| `customer_reviews` | Unique customer/product ratings, purchase-linked eligibility and moderation |
| `orders` | Customer links, order status, totals, delivery details and payment method |
| `order_items` | Order/product links and the purchased name, price, quantity and vendor snapshot |
| `support_messages` | Support requests, resolution state and queue/throttling indexes |
| `password_reset_tokens` | Unique hashed reset tokens, expiry/use timestamps and account/request throttling indexes |
| `vendor_applications` | Guest and customer applications, business uniqueness, optional customer linkage, vendor linkage and review state |
| `vendor_application_limits` | Persistent guest submission limits using hashed requester addresses; five successful submissions/resubmissions per connection per hour |
| `account_recovery_requests` | Username access requests, throttling and administrator review |
| `account_security_events` | Provisioning, application, credential, role/status and recovery events without secrets |

The setup also creates the required foreign keys and unique indexes and inserts six categories and eighteen starting products. It sets the import connection and every table to `utf8mb4` with `utf8mb4_unicode_ci`, including when an empty `econsave_db` already exists with different defaults. Save and import the SQL file as UTF-8 so the emoji remain intact.

Demo login accounts remain optional in `seeds/demo_users.sql`. No demo accounts, orders, addresses, support requests or reset tokens are created by the setup file. Profile photos are files in private storage, and password-reset mail requires separate PHP mail configuration; SQL alone does not configure either service.

Import the setup file once into a new database. Do not import the migrations afterward, and do not re-import the setup file when restarting the website.

## Existing installation

Use migrations to add missing features while keeping existing accounts, products, and orders. Before upgrading, export a database backup from phpMyAdmin and inspect the affected tables using its Structure tab.

The numbered files correspond to the previous update scripts:

| Migration | Previous filename | Use when |
| --- | --- | --- |
| `001_add_vendor_roles.sql` | `update_roles.sql` | `users` is missing both `store_name` and `business_reg_no`; also expands the role choices |
| `002_add_product_reviews.sql` | `update_review.sql` | `products` is missing `review_note`; also expands product statuses |
| `003_add_suspend_reason.sql` | `update_suspend.sql` | `users` is missing `suspend_reason` |
| `004_add_addresses.sql` | `update_addresses.sql` | The `addresses` table does not exist |
| `005_add_support_and_password_recovery.sql` | New | Adds the support inbox and hashed, expiring password-reset tokens; safe to repeat |
| `006_add_product_information.sql` | New | Adds `brand`, `origin`, `ingredients` and `storage` to products; apply once when these columns are absent |
| `007_add_profile_photo.sql` | New | Adds nullable `users.profile_photo`; apply once when this column is absent; existing users keep the initials fallback |
| `008_add_persistent_carts.sql` | New | Adds account cart storage; requires `users` and `products`; safe to repeat |
| `009_add_favorites.sql` | New | Adds account favorites; requires `users` and `products`; safe to repeat |
| `010_revise_account_identity_and_provisioning.sql` | New | Adds usernames, optional privileged contact email, temporary-password state, vendor applications, managed recovery and audit; apply once after `009` using the account upgrade command |
| `012_allow_guest_vendor_applications.sql` | New | Makes `applicant_user_id` nullable and adds persistent guest submission limits; requires `010`, preserves existing records and is safe to repeat |

Apply only the missing migrations, in numeric order, and record each filename and import date in your database change log. A database that already received the old update script does not need the renamed migration.

These are manual migrations. There is no automatic migration runner or migration-history table. The column additions in `001` through `003` are not safe to run twice. If an earlier import completed only part of a migration, inspect the schema and apply only its remaining statements.

## Future changes

For each future database change:

1. Add a new file under `migrations/`, beginning with the next unused number, currently `013`.
2. Include `USE econsave_db;` and the statements needed to upgrade the existing schema. Describe prerequisites and expected results in this README.
3. Update `setup/econsave.sql` to produce the same final structure for new installations. Keep optional test accounts in `seeds/`.
4. Validate the new migration against the previous schema and check that the result matches a fresh setup.
5. Record the applied migration for each database. Keep previously applied migration files unchanged.

Update the included migration range documented here and in the root README whenever the setup snapshot gains another migration.

Migration `010` preserves user IDs and relationships, assigns `user_<ID>` usernames, moves privileged email to contact metadata and consumes outstanding recovery links. `scripts/upgrade-accounts.php --apply` backs up the database and profile photos first. Do not rerun its SQL or import demo seeds to upgrade existing users. See [account system](../docs/account-system.md) for recovery, partial-upgrade handling and credential delivery.

## Profile photo storage

Migration `007` changes only the users table. Photos are stored separately in private `storage/profile-photos/`; grant PHP write access there and back up both the database and that directory. New registrations start with no photo and can upload one from My account. No GD extension is required; PHP `fileinfo` validates MIME types. Serve only `public/` as the document root.

## Saved carts

Apply migration `008` before deploying the saved-cart application changes. It creates `cart_items` without changing existing users, products or orders. Cart edits are saved immediately; logging out ends access to the account cart, and logging in restores it. Guest items merge at login and existing authenticated session carts are saved on their next request. Removed and purchased items do not return on the next login. Cart storage does not reserve stock, and current product availability and prices still apply.

Run `node econsave/scripts/verify-cart-persistence.mjs` from the repository root to compare migration `008` with a fresh install and check real cart, authentication and checkout requests. The harness creates and removes its own randomly named databases and temporary PHP server/session directory. It requires PHP with `pdo_mysql`, Node.js and MySQL permissions to create/drop the temporary databases and a verification trigger; it does not change the installed application database.

Verified on **November 6, 2026**: all **22 cart-persistence checks** and **119 basic-module checks** passed. Migration `008` was applied to the existing local development database; account, product and order counts were unchanged.

## Favorites

Apply migration `009` before deploying Favorites to an existing installation. It creates `favorite_items` without changing existing accounts, carts, products or orders. A customer/product pair can appear only once, and no quantity is stored. Guest favorites merge into the customer's account after login; logout and session invalidation hide the account's list.

Favorites remain independent of cart edits and checkout. Out-of-stock and archived products can remain in Favorites, but only live products with stock can be added to the cart. Run `node econsave/scripts/verify-favorites.mjs` from the repository root to validate fresh/upgrade schema parity and actual guest/customer HTTP flows using disposable databases and sessions.

Verified on **November 6, 2026**: **41 Favorites checks**, **22 cart-persistence checks** and **135 basic-module checks** passed. Migration `009` was applied to the existing local development database; account, product, order and cart-item counts were unchanged.

## Account migration applied November 6, 2026

The account upgrade command backed up the existing database and private profile photos, then applied migration `010` to the local installation. Keep the printed backup directory private and retain it for recovery. All four installed accounts retained their IDs, roles, passwords and relationships; usernames were assigned as `user_<ID>`. A repeat preflight confirmed the migration was already installed and made no changes.

Migration/fresh-schema parity and legacy-account backfill passed in isolated databases. The completed account implementation passed **209 basic-module checks**, **22 cart-persistence checks** and **41 Favorites checks**. A final read-only check confirmed four installed accounts and zero remaining acceptance databases. External sender/transport and owner email recovery configuration remain separate deployment steps; see [account-system.md](../docs/account-system.md).
