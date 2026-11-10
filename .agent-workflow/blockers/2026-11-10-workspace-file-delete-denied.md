# Workspace file deletion requires escalation

- Date: 2026-11-10.
- Context and intended action: remove a duplicate workflow note created during the cart-count task, then update the existing incident instead.
- Exact symptoms: `apply_patch` returned `Failed to delete file`; a native PowerShell `Remove-Item -LiteralPath` retry returned `Access to the path ... is denied.`
- Impact: cleanup of the duplicate note was blocked despite successful workspace file creation and updates.
- Cause: the default execution context permitted file writes but denied this deletion. The file had ordinary Archive attributes, so no read-only attribute explained the failure.
- Troubleshooting: confirmed the exact target existed inside the repository and had been created by this task. Retried the same single-file PowerShell deletion through the escalation mechanism.
- Resolution: the escalated deletion succeeded. The recurring search obstacle was recorded in the existing incident note.
- Prevention: do not assume workspace write access includes deletion. Use exact literal paths and the normal escalation path after a confirmed permission denial; avoid shell-switching or broad deletion commands.
