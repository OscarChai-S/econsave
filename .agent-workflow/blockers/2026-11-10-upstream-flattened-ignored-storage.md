# Upstream directory flattening leaves ignored runtime storage behind

- Date: 2026-11-10.
- Context and intended action: pull the newly merged feature PR and subsequent upstream directory restructure onto local `main`.
- Observable condition: upstream moves `econsave/app`, `public`, `database`, `docs`, `scripts`, and `storage` to the repository root. Git moves the tracked storage ignore file but leaves ignored runtime files in the original `econsave/storage` directory.
- Impact: the pull and fast-forward succeed, but the old runtime directory becomes untracked without its former ignore protection. The private local configuration exists at the old path and is absent from the new root `storage` path. A later blanket stage could otherwise include old private runtime data, and the new application location does not automatically inherit that configuration.
- Investigation: confirmed HEAD matches `origin/main` at `db80b44`, there are no unmerged files, both original workflow-note edits remain, and private-configuration existence differs between the old and new storage paths. File contents were not printed or included in this note.
- Recovery: leave runtime data in place and add a local catch-all `econsave/storage/.gitignore` containing `*`, which also ignores itself. The new tracked root storage ignore file remains intact. Do not migrate runtime data, change Apache configuration, or reimport the database as part of a source-only pull.
- Remaining limitation: local configuration and runtime data need an explicit deployment migration before the restructured application can use them. Source synchronization is complete; runtime migration has not been performed.
- Prevention: when moving directories with ignored runtime data, include deployment instructions for preserving and migrating those files, and check the old directory's ignore protection after checkout.
