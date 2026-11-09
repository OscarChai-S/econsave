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

## Recurrence: read-only account-system planning

- Date: 2026-11-06.
- Context: confirm live table structure before proposing username, provisioning and recovery migrations.
- Observable symptom: a read-only PHP metadata probe returned `Read-only schema inspection could not connect.` An approved retry outside the sandbox returned `Read-only schema inspection could not connect; MySQL error code 2002.`
- Evidence: `Get-Process -Name mysqld,httpd -ErrorAction SilentlyContinue` found neither process in this session. Retrying outside the sandbox did not resolve the connection failure.
- Impact: live migration state could not be independently confirmed. The repository setup schema, migrations `001` through `009`, and dated verification documentation remain available as static evidence.
- Likely cause: the local XAMPP services are currently stopped; there is no evidence that the application schema was deleted or requires reimport.
- Workaround: complete the proposal from inspected source and SQL, explicitly require a live-schema preflight before implementation, and distinguish prior documented test results from checks performed during this planning turn.
- Remaining limitation: no live database verification was completed. Services were not started because this turn is limited to planning and read-only inspection.
- Prevention: check service availability before metadata probes. At implementation time, start the existing configured services with authorization, inspect the current schema, and apply only missing migrations; never reimport the setup snapshot over an existing installation.

## Implementation resolution: November 6, 2026

- Started the existing XAMPP Apache and MySQL services with approval; the configured database became reachable without reimporting setup or replacing application data.
- Completed live preflight and a private database/profile-photo backup, then applied only the missing account migration `010`. All four existing accounts retained their IDs, roles, passwords and relationships.
- The final isolated runs passed 209 basic-module, 22 cart-persistence and 41 Favorites checks. A repeat upgrade preflight detected the installed migration and made no changes.
- The final installed Apache smoke check served login/recovery/help pages, required login for administrator maintenance and denied private configuration/photo-storage URLs. A read-only check confirmed four installed accounts and no remaining acceptance databases. Apache and MySQL remain running for local review.

## Recurrence: pull request acceptance checks

- Date: 2026-11-06.
- Context: rerun the existing isolated acceptance harnesses before publishing a new PR.
- Symptom: the approved basic-module harness returned `mysqli_sql_exception: No connection could be made because the target machine actively refused it`; its cleanup query also could not connect.
- Evidence: the current process inventory found neither MySQL nor Apache running. PHP/JavaScript syntax checks and all 19 stylesheet-encoding checks passed independently.
- Cause and impact: local services had stopped since the earlier verified session. The disposable database harness could not begin; this is not evidence of a schema defect.
- Recovery: start only the existing configured MySQL service through approved escalation and retry the isolated checks. The harnesses provide their own loopback PHP servers, so Apache is unnecessary for these checks. Preserve the installed application database.
- Prevention: check current service availability before database acceptance runs and distinguish earlier documented results from this turn's verification.
- Verified recovery: started the existing MySQL process with its current configuration and reran all three harnesses successfully: 209 basic-module checks, 22 cart-persistence checks and 41 Favorites checks. The checks used disposable databases and loopback SMTP; no external email was sent. MySQL remains running for local use.
