# MariaDB reports equivalent unique indexes in different orders

- Context: Compare the vendor application schema upgraded by migration `012` with a fresh table.
- Symptom: `AssertionError: guest migration matches the fresh-install application schema`. The only difference was the order of the `applicant_user_id` and `business_reg_no` unique index declarations in `SHOW CREATE TABLE`.
- Impact: A strict string comparison incorrectly reported a schema mismatch and stopped the focused verification harness.
- Cause: MariaDB reports the original non-null unique applicant index first after altering its column to nullable. A fresh table with an initially nullable applicant column reports the required business index first. Both tables retain identical column, index and foreign key definitions.
- Troubleshooting: Replaced the boolean assertion temporarily with a detailed equality assertion to isolate the differing declarations. All other schema lines matched.
- Recovery: Normalize only unique-index declaration order and volatile auto-increment counters before comparing schemas. Keep column order, types, nullability, uniqueness, index columns, foreign keys and table options in the comparison.
- Prevention: Compare schema meaning rather than physical declaration order when a migration changes the nullability of uniquely indexed columns.
