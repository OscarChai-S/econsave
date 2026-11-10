# PowerShell search quote escaping

- Date: 2026-11-10.
- Context: check for leftover delivery time controls after removing the checkout selection.
- Intended action: run a combined ripgrep expression containing the HTML attribute `name="slot"`.
- Exact symptom: ripgrep reported `regex parse error`, displayed `(?:co_slot|name=\)`, and ended with `error: unclosed group`.
- Impact: that search provided no usable evidence; application changes and preceding checks were unaffected.
- Cause: backslash-escaped double quotes in a PowerShell double-quoted argument did not preserve the intended regular expression. PowerShell uses different quote escaping rules.
- Recovery: use a single-quoted literal with `rg -F`, or separate simple fixed-string searches. The literal `co_slot` search found no remaining control references.
- Prevention: use PowerShell single-quoted strings for HTML and regular-expression search arguments; use `-F` when regex syntax is unnecessary.
