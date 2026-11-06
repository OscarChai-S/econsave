# Database setup and updates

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
```

## Fresh installation

1. Start MySQL in XAMPP. Start Apache too if you are using phpMyAdmin.
2. In phpMyAdmin, open the Import tab and import `setup/econsave.sql`.
3. Optionally import `seeds/demo_users.sql` afterward to add the four test accounts and assign some starting products to the demo vendor.

The setup file creates `econsave_db`, its complete current tables, starting categories, and starting products. It already includes the changes in migrations `001` through `007`.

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

Apply only the missing migrations, in numeric order, and record each filename and import date in your database change log. A database that already received the old update script does not need the renamed migration.

These are manual migrations. There is no automatic migration runner or migration-history table. The column additions in `001` through `003` are not safe to run twice. If an earlier import completed only part of a migration, inspect the schema and apply only its remaining statements.

## Future changes

For each future database change:

1. Add a new file under `migrations/`, beginning with the next unused number, currently `008`.
2. Include `USE econsave_db;` and the statements needed to upgrade the existing schema. Describe prerequisites and expected results in this README.
3. Update `setup/econsave.sql` to produce the same final structure for new installations. Keep optional test accounts in `seeds/`.
4. Validate the new migration against the previous schema and check that the result matches a fresh setup.
5. Record the applied migration for each database. Keep previously applied migration files unchanged.

Update the included migration range documented here and in the root README whenever the setup snapshot gains another migration.

## Profile photo storage

Migration `007` changes only the users table. Photos are stored separately in private `storage/profile-photos/`; grant PHP write access there and back up both the database and that directory. New registrations start with no photo and can upload one from My account. No GD extension is required; PHP `fileinfo` validates MIME types. Serve only `public/` as the document root.
