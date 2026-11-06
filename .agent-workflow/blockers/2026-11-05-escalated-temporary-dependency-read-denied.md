# Sandboxed Python cannot read escalated temporary dependencies

- Date: 2026-11-05.
- Context: execute a completed notebook with packages downloaded by an approved escalated pip command.

## Symptom and impact

The sandboxed interpreter failed while importing a newly installed dependency:

```text
PermissionError: [Errno 13] Permission denied: '<temporary-dependency-directory>\typing_extensions.py'
```

A separate sandboxed `rg` inspection of the installed Gymnasium package returned `Access is denied. (os error 5)` for package source files.

The temporary location is generally writable, but files produced by the escalated installation are not readable by the sandboxed execution context in this session.

## Recovery and prevention

- Retry the concrete notebook execution through the approved escalation mechanism, using the same isolated dependency path.
- The escalated interpreter successfully imported the new packages and started a Jupyter kernel; the subsequent plotting import failure was a separate user-site configuration issue.
- Do not alter file ACLs or move protected files to bypass sandbox restrictions. Keep installation and verification in compatible permission contexts.

The final escalated execution completed all 17 code cells without errors, and the verified notebook was saved successfully. No permission or ACL changes were required.
