# Discover the application configuration path before searching

- Date: 2026-11-03
- Context: a read-only UX review searched for delivery and cart logic in application code and a presumed configuration directory.
- Exact error: `rg: econsave/config: The system cannot find the file specified. (os error 2)`
- Impact: the requested configuration subtree was not searched; results from the existing application subtree were still returned.
- Confirmed cause: configuration is under `econsave/app/config`, not `econsave/config`.
- Recovery: `rg --files econsave/app -g '*config*'` located `econsave/app/config/config.php`.
- Prevention: discover filenames with `rg --files` before adding an unverified directory to a targeted search. Treat exit code 2 as incomplete search coverage.

## Related recurrence: presumed authentication helper module

- A bounded source read also attempted `econsave/app/core/auth.php`, which does not exist, and returned `Cannot find path ... because it does not exist.`
- Filename discovery located `econsave/app/controllers/auth.php`; the `require_login()` helper is in `econsave/app/core/helpers.php`.
- Use symbol discovery as well as filename discovery before presuming a conventional module layout. Existing source reads remained usable.
