# Application database has not been initialized

- Date: 2026-11-03
- Status: resolved
- Context: locate the application's MySQL database and verify whether its schema exists.

## Symptom and impact

The local database CLI successfully returned the configured data directory. However, `SHOW DATABASES LIKE 'econsave_db'` returned no matching row.

The database service is available, but the application's schema has not been created. Database-backed pages cannot operate until initialization is completed.

## Cause and checks

- The application configuration expects a database named `econsave_db`.
- The runtime data directory matches the `datadir` setting in the local XAMPP database configuration.
- The repository's `econsave/database/econsave.sql` initialization file exists.
- An earlier read-only connection probe during this chat returned `1049 Unknown database 'econsave_db'`; this check confirms that the missing schema remains unresolved.
- No SQL import or database modification was performed during the location check.

## Workaround and prevention

For a fresh installation, import `econsave/database/econsave.sql` once using the database CLI or phpMyAdmin. Import `demo_users.sql` afterward if demonstration accounts are wanted. Do not apply legacy `update_*.sql` migrations after the current base schema, which already includes their fields.

Check schema existence separately from whether the database service is running. Treat the SQL files as initialization scripts; runtime records are stored by the database server, outside the repository.

## Recurrence: XAMPP startup guidance

On 2026-11-03, a subsequent startup check again confirmed that the database service was running but `SHOW DATABASES LIKE 'econsave_db'` returned no matching row. The website still requires the one-time base-schema import. Startup guidance must include this prerequisite rather than suggesting that starting Apache and MySQL alone is sufficient.

## Resolution and file reorganization

A later read-only check on 2026-11-03 returned `econsave_db`, confirming that the schema had been created outside the file-reorganization task. No imports were needed or performed during that task.

Database scripts are now separated into `econsave/database/setup/econsave.sql`, optional `econsave/database/seeds/demo_users.sql`, and numbered files under `econsave/database/migrations/`. Use those paths for future setup guidance. The earlier paths above describe the original incident.
