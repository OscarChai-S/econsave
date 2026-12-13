# Windows PowerShell blocks the local Gmail setup script

- Date: 2026-11-10.
- Context: run the repository's Gmail configuration helper with synthetic credentials in its transport regression suite.
- Exact symptom: `configure-gmail.ps1 cannot be loaded because running scripts is disabled on this system`, followed by `PSSecurityException` and `UnauthorizedAccess`.
- Impact: Windows PowerShell rejects the local script before it validates or saves any settings.
- Cause: the child process inherits the machine's restrictive script execution policy.
- Recovery: launch this reviewed local setup script with `-NoProfile -ExecutionPolicy Bypass` for that process. The regression fixture and documented setup command use this option; no persistent machine or user execution policy is changed.
- Prevention: include the process-specific invocation in Windows setup instructions and test the same launch form. Never include real credentials in command arguments or logs.
- Verification: the setup test successfully saves normalized synthetic credentials without printing them; all fifteen Gmail checks pass.
