# One patch cannot delete and add the same target

- Date: 2026-11-06.
- Context: replace the authentication controller while implementing the approved account-system proposal.
- Exact error: `apply_patch verification failed: invalid patch: multiple operations target ... app\controllers\auth.php`.
- Impact: the entire attempted patch was rejected before any source changes were applied.
- Cause: this apply_patch implementation treats delete/add pairs for one path as duplicate operations.
- Recovery: split deletion and replacement into successive tool calls, retaining the inspected source and the complete intended replacement. Subsequent edits use update hunks wherever practical.
- Prevention: use one operation per path in a patch, or separate a full-file replacement into sequential delete/add calls.
