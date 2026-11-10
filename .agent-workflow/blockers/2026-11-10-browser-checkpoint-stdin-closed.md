# Interactive browser checkpoint used a closed stdin pipe

- Context: release the focused acceptance harness after its manual browser checkpoint.
- Symptom: `write_stdin failed: stdin is closed for this session; rerun exec_command with tty=true to keep stdin open`.
- Impact: sending Enter cannot finish the checkpoint early. Its existing five-minute timeout still completes verification and cleanup.
- Cause: the command was launched without a PTY, so the execution tool did not keep interactive stdin open.
- Recovery: finish independent validation while the bounded checkpoint expires, then confirm the process completed and its disposable databases/uploads were cleaned. Do not kill it before its cleanup handler runs.
- Prevention: launch interactive `--browser` harnesses with `tty=true`, or use their documented bounded timeout. Noninteractive default runs do not need a PTY.
