# Package download blocked by network sandbox

- Date: 2026-11-05.
- Context: install missing notebook dependencies into an isolated temporary directory.

## Symptom and impact

`python -m pip install --target <temporary-dependency-directory> gymnasium nbclient ipykernel` retried the package index and failed with:

```text
Failed to establish a new connection: [WinError 10013]
An attempt was made to access a socket in a way forbidden by its access permissions
ERROR: Could not find a version that satisfies the requirement gymnasium (from versions: none)
ERROR: No matching distribution found for gymnasium
```

The final distribution error is a consequence of failed index access; it is not evidence that Gymnasium lacks a compatible release.

## Recovery

Retried the same scoped installation through `sandbox_permissions=require_escalated`. The approved command reached the index and downloaded Gymnasium and the notebook execution dependencies successfully; installation completion is checked separately.

The installation subsequently completed with exit code 0, and the notebook executed successfully using the installed packages.

## Prevention

When pip reports a socket-permission error, distinguish sandbox network denial from package compatibility. Retry the required command using the approved escalation mechanism instead of changing package versions or bypassing network restrictions.
