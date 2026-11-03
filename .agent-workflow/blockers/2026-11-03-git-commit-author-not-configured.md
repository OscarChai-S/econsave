# Git commit author is not configured

- Date: 2026-11-03
- Context: commit the staged and validated changes for a requested pull request.
- Intended action: run `git commit` before pushing the feature branch.

## Symptoms and impact

Git returned `Author identity unknown` and `fatal: unable to auto-detect email address`, with exit code 128. Neither `git config --get user.name` nor `git config --get user.email` returned a value. The commit was not created, and the dependent push and pull request commands did not run.

## Recovery

The GitHub CLI is already authenticated. `gh api user` successfully returned the active account's public profile and numeric account ID. Use that verified profile for the commit author and construct its GitHub no-reply address from the returned ID and login.

Supply the identity only to the requested commit using `git -c user.name=... -c user.email=... commit ...`. This avoids changing global or repository identity settings and does not borrow an unrelated existing commit's author. Profile values and machine-derived fallback addresses are intentionally omitted from this incident record.

## Future workflows

Check the effective Git author configuration before preparing a commit. If it is absent and GitHub authentication exists, use the authenticated account's verified profile and no-reply address for a commit-scoped identity. Ask the user only if the author cannot be established from available authenticated context.
