

## Last Commited, 6 Nov 2026, 11:54 AM

# Requirements

- Download **XAMPP**

# Environment

Move **econsave** folder to `C:\xampp\htdocs\econsave`

# How to use

1. Open XAMPP Control Panel
2. Start **Apache** & **MySQL**
3. Open `http://localhost/phpmyadmin`
4. For a new database, import `econsave/database/setup/econsave.sql` **once**. Optionally import `econsave/database/seeds/demo_users.sql` afterward for test accounts.
5. Open `http://localhost/econsave/` to view the website

# Database files

| Folder                            | Purpose                                          |
| --------------------------------- | ------------------------------------------------ |
| `econsave/database/setup/`      | Complete database setup for a fresh installation |
| `econsave/database/seeds/`      | Optional demo accounts and test data             |
| `econsave/database/migrations/` | Numbered updates for existing databases          |

If you already have a database, use only the migrations it needs. The current setup file already includes migrations `001` through `007`; do not import them after a fresh setup.

See the [database instructions](econsave/database/README.md) for migration prerequisites and future updates.

See the [Section 4.3 checklist and verification](econsave/docs/basic-modules.md) for the implemented basic modules and the reproducible local acceptance command.

Use the [detailed manual verification cases](econsave/docs/manual-verification.md) to review installation, profile photos, member administration, password recovery and the product/cart/order flows. The guide includes prerequisites, expected results and a results log.

# Storefront and account recovery

For an existing database with migrations `001`–`004`, apply `005_add_support_and_password_recovery.sql`, `006_add_product_information.sql` and `007_add_profile_photo.sql` in order. Apply `007` once only when `users.profile_photo` is absent. These preserve existing accounts, products and orders.

The Help page saves requests to the administrator's Support inbox, including when email recovery is unavailable. Administrators must verify identity before helping with account access; a help request never grants access by itself.

Password reset email is disabled until a mail transport is configured in PHP. Set `ECONSAVE_RESET_MAIL_ENABLED=1`, `ECONSAVE_MAIL_FROM` to a valid sender, and `ECONSAVE_PUBLIC_URL` to the canonical public application URL. Use HTTPS outside localhost. Restart Apache after changing its environment. Reset tokens are hashed in the database, expire after 30 minutes, and are consumed once; successful reset invalidates other reset links and existing authenticated sessions when they next refresh. Test delivery with a controlled mailbox before enabling this in a deployed environment.

See [password recovery setup and verification](econsave/docs/password-recovery.md) for XAMPP, local SMTP capture, the CLI configuration probe and deployment settings. Failed transport submissions invalidate their reset token and emit a diagnostic without email addresses or reset links.

After registering, open **My account → Profile photo** to upload, replace or remove your photo. This one feature covers both profile and member photo uploads. Photos appear in My account, the account menu, and administrator user lists/details. They are private to the owner and administrators. PHP needs the `fileinfo` extension and write access to `econsave/storage/profile-photos`; storage must remain outside the public document root.

Administrators can search/filter **Admin console → Users**, then select a name or **Details** to see contact information, account status, saved delivery addresses and recent orders. The assignment's Member role is named **Customer** in this application. Vendor and staff roles retain their existing access.

The document root must point to `econsave/public`, with `/econsave` routed to `public/index.php?url=...` for non-file paths. Moving the whole application into `htdocs` without this mapping is insufficient and exposes private application directories. Database connection defaults remain XAMPP-compatible; deployments and isolated checks can override `ECONSAVE_DB_HOST`, `ECONSAVE_DB_NAME`, `ECONSAVE_DB_USER` and `ECONSAVE_DB_PASS`.

Existing sessions created before password-fingerprint checks were introduced need to log in again after this upgrade.

At checkout, choose a delivery date using the calendar, then choose one of the available times for that day. Changing the date clears the previous time selection. Delivery windows close one hour before their start and do not represent a capacity reservation. Connect an actual fulfilment-capacity service before advertising guaranteed slots or coverage.

Product brand, origin, ingredients/allergens and storage fields are optional seller-supplied facts and follow the existing listing-review rules. Upload genuine product photographs through Sell. The original storefront design and emoji image fallback were restored on request; supplier fields remain available to sellers and reviewers.
