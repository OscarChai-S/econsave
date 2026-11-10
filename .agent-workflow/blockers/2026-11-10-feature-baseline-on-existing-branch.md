# Completed feature baseline belongs to another existing branch

- Context: implement high-priority additions while preserving the completed basics and revised account system.
- Symptom: the checkout was on `main`, lacked migrations and account documentation, and contained only the original application. The expected XAMPP document-root copy did not exist (`Cannot find path ... because it does not exist`).
- Impact: implementing against this checkout would duplicate or discard completed account, cart, Favorites and security work.
- Cause: the repository reflog shows a checkout from the existing account implementation branch to `main`. Apache serves the workspace's `econsave/public` through an alias, rather than a separate htdocs copy.
- Investigation: inspected status, reflog, branches, the existing branch tree and Apache alias configuration. The completed implementation is committed on `codex/account-provisioning-cart-favorites`.
- Recovery: resume the existing implementation branch before making new changes. Preserve untracked storage and workflow notes. No new branch or commit is needed.
- Prevention: compare the current branch and migration files with the task's expected baseline before developing or importing SQL. Inspect Apache aliases before assuming a second deployed source tree.
