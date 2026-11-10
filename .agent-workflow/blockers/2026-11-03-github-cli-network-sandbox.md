# GitHub CLI network and credential access in the sandbox

- Date: 2026-11-03
- Context: create a pull request for the current repository changes.
- Intended action: check GitHub authentication, the repository default branch, and existing open pull requests using `gh`.

## Symptoms and impact

Within the default sandbox, `gh auth status` reported that the configured tokens were invalid. Both `gh repo view` and `gh pr list` then failed with `connectex: An attempt was made to access a socket in a way forbidden by its access permissions.` Repository inspection and pull request creation could not proceed through these sandboxed requests.

## Cause and recovery

The sandbox restricts network access and access to the credential store. The authentication warning did not indicate that credentials actually needed replacing: rerunning the same read-only checks with `sandbox_permissions=require_escalated` succeeded, authenticated through the existing keyring, returned the repository default branch, and confirmed there were no open pull requests.

No credentials were changed or copied. Token values and account identifiers are intentionally omitted from this note.

## Future workflows

When GitHub commands fail with this socket error, retry the required command through the approved escalation mechanism. Verify authentication outside the sandbox before asking the user to sign in again. Continue to use the existing credential helper, and never print or persist credential values.

## Recurrence: new pull request on November 6, 2026

- Sandboxed authentication again reported invalid tokens, and repository/PR queries returned the same socket-permission error.
- Reading this incident identified the validated recovery. Escalated authentication, repository inspection, PR lookup and fetch succeeded with the existing credential store.
- The previous feature PR was already merged, and the fetched default branch included additional commits. Prepare a new feature branch and compare it with the freshly fetched default branch before publishing.
- No credential replacement or configuration changes were needed. Treat sandbox authentication failures as inconclusive until the approved retry completes.

## Recurrence: new pull request on November 10, 2026

- Context: inspect open pull requests and refresh the base branch before publishing the existing workspace changes.
- Symptom: sandboxed `gh pr list` failed with `connectex: An attempt was made to access a socket in a way forbidden by its access permissions.`
- Impact and cause: network restrictions prevented the GitHub API query; this was the same sandbox limitation described above.
- Recovery: approved escalation successfully listed open pull requests, resolved the repository's current default branch, and fetched `origin`. No open pull requests existed, and local `main` matched the fetched `origin/main`.
- Prevention: use the approved escalation path for GitHub API requests and remote Git operations in this environment. Resolve repository metadata through GitHub because an older remote URL can redirect after a repository rename.
