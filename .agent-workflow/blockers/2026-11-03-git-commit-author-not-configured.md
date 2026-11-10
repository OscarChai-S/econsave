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

## Recurrence: pull request preparation on November 10, 2026

- The effective Git configuration again supplied neither `user.name` nor `user.email`, so a normal commit would encounter the same author-identity failure.
- An approved `gh api user` query successfully established the authenticated account's profile and numeric ID.
- Reuse the verified account with a GitHub no-reply address through commit-scoped `git -c` options. Keep repository and global Git identity settings unchanged, and omit the profile values from this incident log.
