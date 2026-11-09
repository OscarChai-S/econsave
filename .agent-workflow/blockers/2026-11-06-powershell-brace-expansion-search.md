# PowerShell does not expand Bash-style file lists

- Date: 2026-11-06.
- Context and intended action: search several PHP controllers for role checks and validation during an implementation audit.
- Exact error: `ParserError: Missing argument in parameter list.`
- Observable trigger: a controller path used a Bash-style `{cart,order,sell,staff,vendor,admin,auth}.php` filename list in PowerShell.
- Impact: PowerShell rejected the entire command before any of its reads or searches ran. No repository or application state changed.
- Confirmed cause: Bash brace expansion is not valid PowerShell path-list syntax.
- Troubleshooting and result: reran `rg` with the controller directory as a normal argument and narrowed searches for shared helpers, JavaScript and CSS. The reads and searches succeeded.
- Workaround: use explicit path arguments, a PowerShell array splatted into the command, or a directory plus `rg` glob filters.
- Prevention: check the configured shell before composing commands; avoid Bash brace expansion in PowerShell commands.
