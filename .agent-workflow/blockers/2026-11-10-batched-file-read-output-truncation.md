# Batched file reads exceeded tool output limits

- Context: Read the design skill, shared stylesheet, templates, and browser guidance during an optical alignment review.
- Symptom: Combined command outputs returned `Warning: truncated output` and omitted portions of the requested files.
- Impact: Some source and reference material required narrower follow-up reads before its contents could be relied upon.
- Cause: Several long files were returned in a single command with an output budget smaller than their combined contents.
- Recovery: Used `rg` to locate relevant rules and small `Get-Content` slices to inspect the needed sections.
- Prevention: Batch independent searches, but keep returned file content focused. Read long skill references separately and request only relevant source sections when a complete file is not necessary.

## Feature implementation recurrence

- Reading several PHP files plus long skill references again exceeded the output budget (`Warning: truncated output`). Restrict subsequent reads to one or two relevant files, or use line slices and symbol searches. Missing sections must be reread before relying on them.

## Public vendor application recurrence

- Broad vendor searches and combined template/reference reads again returned `Warning: truncated output`. Continue with bounded symbol searches and short source slices; budget for the tool's formatted output as well as the raw file length.

## Pull request preparation recurrence

- Reading two feature documents together with the controller/core/model diff exceeded the output budget and returned `Warning: truncated output (original token count: 15747)`.
- The summary documents were readable, but the complete diff could not be assessed from that output. Use individual diff groups and narrow script searches before preparing the PR description; do not treat truncated output as a full review.
