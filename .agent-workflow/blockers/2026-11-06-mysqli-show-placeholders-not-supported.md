# Prepared SHOW probes reject placeholders

- Date: 2026-11-06.
- Context: check whether the installed database has the saved-cart table and the profile-photo column before applying an additive migration.
- Observable symptom: `db_query("SHOW TABLES LIKE ?", "s", ["cart_items"])` returned `false` with MySQL error number `1064`. A similar parameterized `SHOW COLUMNS ... LIKE ?` probe also returned `false`.
- Impact: these probes could not distinguish missing schema objects from invalid diagnostic SQL. In particular, the failed column probe did not prove that the profile-photo migration was missing.
- Confirmed cause: the local server rejects placeholders in these prepared `SHOW ... LIKE` statements.
- Troubleshooting: queried `information_schema.tables` and `information_schema.columns` with bound schema/table/column values. These probes succeeded and confirmed that the cart table was absent while the profile-photo column existed.
- Workaround: use parameterized `SELECT` queries against `information_schema` for schema discovery. Inspect `db_last_errno()` whenever a diagnostic query returns `false`.
- Prevention: distinguish an empty result array from a failed query; never decide to reapply a migration based only on a failed metadata probe.
