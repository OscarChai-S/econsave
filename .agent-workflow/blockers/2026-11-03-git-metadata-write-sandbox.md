# Git metadata writes require sandbox escalation

- Date: 2026-11-03
- Context: stage and commit the existing workspace changes for a requested pull request.
- Intended action: run `git add --all` before checking the staged diff.

## Symptoms and impact

The default sandbox returned `fatal: Unable to create '<repository>/.git/index.lock': Permission denied` with exit code 128. Staging did not complete, so the dependent staged-diff checks were not run.

## Cause and recovery

The workspace permits source-file edits but explicitly gives `.git` read-only access. An approved command prefix does not itself grant a sandboxed process permission to write Git metadata. Creating the pull request branch had already succeeded through explicit sandbox escalation.

The escalated retry of `git add --all` succeeded. The next staged-diff check ran and found a separate documentation whitespace issue, confirming that Git metadata access had been restored for the escalated operation.

Retry metadata-changing Git commands with `sandbox_permissions=require_escalated` and retain ordinary sandboxed access for read-only inspection. Do not delete lock files or change filesystem permissions in response to this error; it is an access restriction rather than evidence of a stale lock.

## Future workflows

Check the workspace permission profile before staging, committing, fetching, or creating a branch. Request the narrow required escalation for Git operations when `.git` is read-only, and check command exit codes before running dependent steps.
