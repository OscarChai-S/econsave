# PowerShell null conversion breaks optional File.Replace backup argument

- Date: 2026-11-05.
- Context: atomically save three completed notebooks after creating and verifying separate original backups.

## Exact error and impact

Calling `[System.IO.File]::Replace($stagingPath, $targetPath, $null)` from PowerShell failed with:

```text
Exception calling "Replace" with "3" argument(s):
"The path is empty. (Parameter 'path')"
```

The first staged completed notebook was created, but replacement failed during argument validation. The original notebook files and separately created backups remained present. The retry verifies their complete hashes before replacing anything.

## Cause and tested recovery

PowerShell converts an untyped `$null` supplied to this string parameter into an empty string. The .NET API rejects that as an empty backup path.

- `[NullString].FullName` resolves to `System.Management.Automation.Language.NullString`.
- Copied an original and a completed notebook to two fresh temporary test paths.
- Called `[System.IO.File]::Replace($testSource, $testTarget, [NullString]::Value)`.
- The operation succeeded, consumed the staged test source, and produced a target whose SHA-256 hash matched the completed notebook.
- Use `[NullString]::Value` for the optional backup path and reuse an already staged notebook only after verifying its hash. Continue retaining the separately verified original backups.
- Verified final outcome: the corrected command atomically replaced all three requested notebooks. Each saved file matched the completed notebook's fixed SHA-256 hash, each original backup still matched the original hash, and all staged sources were consumed by replacement.

## Prevention

When calling a .NET API from PowerShell with an optional string argument that must be null, use the explicit typed-null sentinel. Test unfamiliar file-replacement calls on temporary copies before applying them to external user artifacts.
