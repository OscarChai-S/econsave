# PowerShell security module fails when launched through Node

- Date: 2026-11-10.
- Context: test the interactive Gmail setup script using synthetic credentials in a child PowerShell process.
- Exact symptom: `ConvertTo-SecureString` reports that `Microsoft.PowerShell.Security` was found but the module could not be loaded.
- Impact: thirteen transport checks pass, but the setup-script check cannot run.
- Evidence: the parent runtime uses PowerShell 7; importing the security module in a directly launched Windows PowerShell process succeeds. The failure occurs when Node launches Windows PowerShell with the inherited environment.
- Confirmed cause: inherited PowerShell module search paths from another PowerShell edition. An explicit child-process import reports duplicate type-data members for `System.Security.AccessControl.ObjectSecurity`, including `AuditToString` and `AccessToString`.
- Controlled probe: preserving the inherited `PSModulePath` fails; removing that variable from the child environment lets Windows PowerShell discover its own modules and load the security module successfully.
- Recovery: the setup-script test removes only `PSModulePath` from its child environment. Application settings, the installed PowerShell environment and transport security remain unchanged.
- Prevention: isolate edition-specific module paths when launching a different PowerShell edition through a non-PowerShell process. Keep all credential fixtures synthetic.
- Verification: after this isolation and the process-specific script-policy fix, all fifteen Gmail checks pass, including secure setup and web-runtime configuration loading.
