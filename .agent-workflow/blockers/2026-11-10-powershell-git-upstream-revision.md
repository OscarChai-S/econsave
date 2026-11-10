# Quote Git upstream revisions in PowerShell

- Date: 2026-11-10.
- Context and intended action: compare the checked-out branch with its upstream before pulling from GitHub.
- Exact error: `git rev-list --left-right --count HEAD...@{upstream}` returned `fatal: ambiguous argument 'dQBwAHMAdAByAGUAYQBtAA==': unknown revision or path not in the working tree.`
- Impact: the upstream comparison failed; the subsequent independent comparison with `origin/main` succeeded. No working-tree changes resulted.
- Likely cause: PowerShell interpreted the unquoted `@{upstream}` syntax and changed the native command argument.
- Troubleshooting and successful workaround: `git rev-list --left-right --count 'HEAD...@{upstream}'` succeeded and returned `0 0`.
- Prevention: single-quote complete Git revision arguments containing braces, especially `@{upstream}` and stash references, when invoking Git from PowerShell.
