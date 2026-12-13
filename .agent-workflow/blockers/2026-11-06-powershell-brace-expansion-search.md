# PowerShell does not expand Bash-style file lists

## Literal wildcard search argument recurrence

- Date: 2026-11-10.
- Context: locate cart badge tests before adding Cart/Favorites navigation.
- Exact error: `rg: scripts/*.mjs: The filename, directory name, or volume label syntax is incorrect. (os error 123)`.
- Cause: the wildcard path reached `rg` literally rather than expanding to files in PowerShell.
- Impact: results from the explicit file were returned, but the wildcard search did not run.
- Recovery: reran the search against `scripts` with `-g '*.mjs'`.
- Prevention: pass directories and `rg` glob filters instead of shell-expanded wildcard paths.

- Date: 2026-11-06.
- Context and intended action: search several PHP controllers for role checks and validation during an implementation audit.
- Exact error: `ParserError: Missing argument in parameter list.`
- Observable trigger: a controller path used a Bash-style `{cart,order,sell,staff,vendor,admin,auth}.php` filename list in PowerShell.
- Impact: PowerShell rejected the entire command before any of its reads or searches ran. No repository or application state changed.
- Confirmed cause: Bash brace expansion is not valid PowerShell path-list syntax.
- Troubleshooting and result: reran `rg` with the controller directory as a normal argument and narrowed searches for shared helpers, JavaScript and CSS. The reads and searches succeeded.
- Workaround: use explicit path arguments, a PowerShell array splatted into the command, or a directory plus `rg` glob filters.
- Prevention: check the configured shell before composing commands; avoid Bash brace expansion in PowerShell commands.
