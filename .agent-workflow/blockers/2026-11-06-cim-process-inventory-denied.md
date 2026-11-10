# CIM process inventory is unavailable in the sandbox

- Date: 2026-11-06.
- Context: after successful cart and basic-module acceptance runs, determine whether another verification process accounts for databases matched by a broad temporary-schema query.
- Intended action: inspect Node process command lines using `Get-CimInstance Win32_Process`.
- Observable symptom: PowerShell returned `Get-CimInstance: Access denied`.
- Impact: the optional process attribution check was unavailable. This did not block application verification or the completed database migration.
- Likely cause: sandbox or host restrictions on Windows CIM/WMI process metadata.
- Recovery: a database query limited to the cart harness's own schema prefix returned zero remaining databases. Both completed harnesses had successfully executed cleanup for their exact generated schema names. Other matching schemas were left untouched.
- Prevention: verify cleanup using exact task-owned database names and avoid inferring ownership from broad prefixes. Use ordinary process inventory when only process existence is needed; request privileged metadata access only when it is necessary for the task.

## Recurrence and verified metadata-access workaround

- Date: 2026-11-10.
- Context: identify the Apache executable and configuration root while diagnosing a localhost 404.
- Exact failing command: `Get-CimInstance Win32_Process -Filter "name = 'httpd.exe'" | Select-Object ExecutablePath, CommandLine`.
- Observable symptom: the sandboxed command returned `Get-CimInstance: Access denied`.
- Impact: the first process-metadata check could not establish which Apache installation was serving localhost.
- Troubleshooting and result: repeated the same read-only command through the explicit sandbox escalation mechanism. It succeeded and identified the XAMPP Apache executable and its configuration root. Direct configuration reads and HTTP requests then confirmed the application alias.
- Confirmed workaround: use approved escalation for necessary CIM process metadata when the sandbox denies access. Use direct configuration reads and HTTP probes for routing checks where process command lines are unnecessary.
