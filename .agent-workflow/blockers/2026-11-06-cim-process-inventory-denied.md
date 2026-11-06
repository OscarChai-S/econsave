# CIM process inventory is unavailable in the sandbox

- Date: 2026-11-06.
- Context: after successful cart and basic-module acceptance runs, determine whether another verification process accounts for databases matched by a broad temporary-schema query.
- Intended action: inspect Node process command lines using `Get-CimInstance Win32_Process`.
- Observable symptom: PowerShell returned `Get-CimInstance: Access denied`.
- Impact: the optional process attribution check was unavailable. This did not block application verification or the completed database migration.
- Likely cause: sandbox or host restrictions on Windows CIM/WMI process metadata.
- Recovery: a database query limited to the cart harness's own schema prefix returned zero remaining databases. Both completed harnesses had successfully executed cleanup for their exact generated schema names. Other matching schemas were left untouched.
- Prevention: verify cleanup using exact task-owned database names and avoid inferring ownership from broad prefixes. Use ordinary process inventory when only process existence is needed; request privileged metadata access only when it is necessary for the task.
