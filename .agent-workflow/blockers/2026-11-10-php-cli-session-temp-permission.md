# PHP CLI session storage denied in Windows Temp

- Date: 2026-11-10.
- Context and intended action: run a read-only PHP CLI reproduction of a form redirect in an external coursework project, using a shutdown callback to inspect temporary session data.
- Observable symptom: `session_start(): open(C:\Windows\Temp\sess_[redacted], O_RDWR) failed: Permission denied (13)` followed by `Failed to read session data: files`. Those warnings also caused `Cannot modify header information - headers already sent`.
- Impact: session-storage warnings contaminated the redirect reproduction and could be mistaken for the application's original failure.
- Likely cause: the probe explicitly selected the system Windows Temp directory, which was not writable in its execution context.
- Troubleshooting: the original probe still exposed the premature controller exit, but its warnings made the result insufficiently isolated. The required escalated retry used the current process's normal temporary directory through PowerShell's `$env:TEMP` as `session.save_path`.
- Successful workaround: the retry completed without session or header warnings and confirmed that the controller exited before preparing the destination page's session data.
- Prevention: avoid hardcoding `C:\Windows\Temp`. Resolve the runtime's actual temporary directory, or select a known writable test directory. Keep session-storage failures separate from the redirect behavior being investigated. The retry changed both execution permissions and the temporary path, so it does not establish whether either change alone was sufficient.
