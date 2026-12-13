# Inspect active ignore rules before assuming a root gitignore

- Date: 2026-11-10.
- Context and intended action: inspect ignore rules before staging the pending application changes for a new pull request.
- Exact error: reading the repository-root `.gitignore` returned `Cannot find path '.gitignore' because it does not exist.`
- Impact: that read did not establish how private storage, generated evidence, or local configuration are excluded. No files were staged by this attempt.
- Cause: a root `.gitignore` is optional; Git can also use nested ignore files, repository-local excludes, and a configured global ignore file.
- Recovery: inspect tracked/untracked paths and use `git check-ignore -v` for specific private and generated paths before staging. Check file existence before reading an optional ignore file.
- Verified outcome: `git check-ignore -v` confirmed that `econsave/storage/.gitignore` excludes both the private local configuration and generated verification output. The root file is unnecessary for those paths.
- Prevention: discover the repository's effective ignore rules rather than assuming a root file exists. Keep local configuration, captured email, and generated evidence out of the PR.

## Mail configuration diagnosis recurrence

- Date: 2026-11-10.
- Symptom: searching a named root `.gitignore` returned `The system cannot find the file specified. (os error 2)`.
- Recovery: `git check-ignore -v storage/local-config.php storage/mail-outbox/probe.json` confirmed that `storage/.gitignore` protects both paths after the directory restructure. The missing root ignore file does not prevent private local mail configuration.
