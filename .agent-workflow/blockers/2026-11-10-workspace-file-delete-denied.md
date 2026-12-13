# Workspace file deletion requires escalation

- Date: 2026-11-10.
- Context and intended action: remove a duplicate workflow note created during the cart-count task, then update the existing incident instead.
- Exact symptoms: `apply_patch` returned `Failed to delete file`; a native PowerShell `Remove-Item -LiteralPath` retry returned `Access to the path ... is denied.`
- Impact: cleanup of the duplicate note was blocked despite successful workspace file creation and updates.
- Cause: the default execution context permitted file writes but denied this deletion. The file had ordinary Archive attributes, so no read-only attribute explained the failure.
- Troubleshooting: confirmed the exact target existed inside the repository and had been created by this task. Retried the same single-file PowerShell deletion through the escalation mechanism.
- Resolution: the escalated deletion succeeded. The recurring search obstacle was recorded in the existing incident note.
- Prevention: do not assume workspace write access includes deletion. Use exact literal paths and the normal escalation path after a confirmed permission denial; avoid shell-switching or broad deletion commands.

## Provider-reference note cleanup recurrence

- Date: 2026-11-10.
- Symptom: removing a newly created workflow note through `apply_patch` again returned `Failed to delete file`.
- Recovery: a separate, actual Google documentation redirect failure had also occurred. Corrected the note in place to record that observed failure and retained it as distinct knowledge; updated the existing empty-web-response note separately. No deletion or escalation was needed.
