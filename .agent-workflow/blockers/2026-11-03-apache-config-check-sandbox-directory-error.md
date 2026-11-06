# Apache configuration check reports a valid external directory as invalid in the sandbox

- Date: 2026-11-03
- Context: run Apache's read-only `httpd.exe -S` inspection while preparing a configuration-only solution for a separate local PHP project.
- Status: verified workaround.

## Error and impact

Inside the sandbox, Apache reported:

```text
AH00526: Syntax error on line 61 of <Apache configuration>/extra/httpd-vhosts.conf:
<Directory "<external-project>/app"> path is invalid.
```

The target directory had already been listed successfully through PowerShell, and the running Apache instance served the project. Treating the diagnostic as a confirmed configuration defect would have led to an unnecessary path change.

Personal filesystem paths are redacted.

## Cause, troubleshooting, and workaround

- A sandboxed `httpd.exe -S` reported the directory error.
- Repeated the identical read-only command with `sandbox_permissions: require_escalated`.
- The approved execution returned the virtual-host configuration successfully with exit code 0.
- The observed difference confirms a sandbox-specific validation failure; the exact native filesystem restriction is not identified.

For Apache configuration checks involving project directories outside the writable workspace, use the approved escalation mechanism when a valid path is unexpectedly rejected. Do not infer that the real Apache service cannot read the directory solely from a sandboxed validation result.

## Prevention

Compare native configuration-check errors with direct filesystem access and an HTTP response from the running service. Verify suspicious access-related errors with a read-only elevated check before proposing configuration changes.
