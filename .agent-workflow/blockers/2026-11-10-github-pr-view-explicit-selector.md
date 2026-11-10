# GitHub PR lookup requires a selector with an explicit repository

- Date: 2026-11-10.
- Context and intended action: verify a newly created pull request's state, base branch, and URL using GitHub CLI.
- Failed command shape: `gh pr view --repo OWNER/REPOSITORY --json number,title,url,state,baseRefName,headRefName,isDraft`.
- Exact error: `argument required when using the --repo flag`.
- Impact: the lookup failed after the push and pull request creation had succeeded. The pull request remained open and no repository content was lost.
- Confirmed cause: supplying `--repo` requires an explicit pull request number, URL, or branch instead of implicit current-branch resolution.
- Recovery: rerun `gh pr view NUMBER --repo OWNER/REPOSITORY --json ...`. The explicit-number lookup succeeded and confirmed the pull request was open, targeted `main`, and used the intended feature branch.
- Prevention: retain the identifier returned by `gh pr create` and supply it to subsequent `gh pr view` commands that specify `--repo`. Check each command's exit code before treating a batch as completely successful.
