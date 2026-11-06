# User profile directory enumeration denied

- Date: 2026-11-06.
- Context: locate the existing Practical 02 notebook after confirming that it is outside the active repository.
- Exact symptom: `Get-ChildItem -LiteralPath '<user-profile>' -Directory -Name` returned `Access to the path '<user-profile>' is denied.`
- Impact: broad profile discovery was unavailable; no notebook files were changed.
- Likely cause: the sandbox permits targeted reads of some known descendants while denying enumeration of the profile root.
- Recovery: consulted existing repository-local notebook incidents, listed the known notebook preparation directory under the system temporary directory, and read its authoring configuration to locate the original notebook. Targeted reads of the notebook directory succeeded.
- Prevention: reuse known artifact locations and preparation metadata before enumerating broad profile directories. Keep external artifact saves subject to the configured filesystem approval mechanism.
