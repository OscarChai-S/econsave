# Local XAMPP services stopped before verification

- Date: 2026-11-03
- Context: apply additive support/recovery/product-information migrations and run isolated acceptance checks for the website improvements.
- Status: resolved; services started and acceptance checks passed.

## Symptom and impact

The PHP migration helper could not obtain a database connection and stopped at `Additive support/recovery tables applied`. No migration was applied by that attempt. A process inventory showed neither `mysqld` nor `httpd` running.

## Cause and troubleshooting

The prior database incident records that the application schema exists. The observed obstacle is stopped local services, rather than evidence that the schema needs reimporting.

- PHP and Node syntax checks passed before the database attempt.
- Inspected the current database helper and existing setup incidents.
- Confirmed that the Apache and database processes were absent.

## Recovery and prevention

Start the existing XAMPP services with their current configuration, then retry the additive migrations and acceptance checks. Starting those services writes to XAMPP's runtime directories outside the workspace and requires the sandbox escalation path.

Do not reimport the setup snapshot as a response to a failed connection. Check service availability separately from schema existence, and preserve existing application data.

## Verified outcome

Started the existing Apache and MySQL services through the sandbox escalation path. Applied the additive migrations successfully, then passed the isolated HTTP/database checks for cart persistence, checkout continuation, address and payment drafts, stock changes, vendor permissions, support requests and password reset. Temporary fixtures were removed. The local services remain running for website review.
