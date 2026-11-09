# Disabling autocrlf caused false whitespace findings

- Date: 2026-11-06.
- Context and intended action: check the completed application patch for whitespace errors without noisy line-ending conversion warnings.
- Observable symptom: `git -c core.autocrlf=false diff --check` treated CRLF source lines as additions with trailing whitespace, producing thousands of findings and a truncated tool response (`original token count: 138729`).
- Impact: that check was not valid evidence of source formatting defects, and the oversized response obscured unrelated smoke-test output.
- Confirmed cause: this Windows checkout uses `core.autocrlf=true`. Overriding it to false disabled the normal working-tree line-ending conversion during diff generation.
- Troubleshooting: confirmed the repository setting with `git config --get core.autocrlf`; reran the check with normal conversion and `core.whitespace=blank-at-eol,blank-at-eof,space-before-tab,cr-at-eol`.
- Successful workaround: the corrected application/doc/test diff check exited 0. Ordinary notices that LF will become CRLF remain informational.
- Prevention: preserve this checkout's autocrlf behavior. If necessary, recognize CR at line endings through a per-command whitespace setting rather than disabling conversion. Bound captured output before running a broad diagnostic.
- No source files or repository configuration were changed to resolve the tooling issue.
