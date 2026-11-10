# Interactive browser checkpoint used a closed stdin pipe

## Admin navigation and support filters recurrence

- Date: 2026-11-10.
- The basic-module harness again reached its browser checkpoint successfully but could not accept Enter because the command used plain pipes.
- Desktop and 390-pixel browser checks completed against its isolated server. Retain the built-in five-minute checkpoint expiry and poll for remaining permission/account checks and cleanup.
- Use `tty=true` when starting future `--browser` verification sessions that should be released interactively.
- Verified recovery: the checkpoint expired as designed; the remaining moderation/account checks ran, and the harness exited 0 after all 246 checks and its cleanup handlers.

- Context: release the focused acceptance harness after its manual browser checkpoint.
- Symptom: `write_stdin failed: stdin is closed for this session; rerun exec_command with tty=true to keep stdin open`.
- Impact: sending Enter cannot finish the checkpoint early. Its existing five-minute timeout still completes verification and cleanup.
- Cause: the command was launched without a PTY, so the execution tool did not keep interactive stdin open.
- Recovery: finish independent validation while the bounded checkpoint expires, then confirm the process completed and its disposable databases/uploads were cleaned. Do not kill it before its cleanup handler runs.
- Prevention: launch interactive `--browser` harnesses with `tty=true`, or use their documented bounded timeout. Noninteractive default runs do not need a PTY.
