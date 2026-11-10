# Discover the application configuration path before searching

## Recurrence: browser-comment form cleanup

- Date: 2026-11-10.
- Context: locate authentication validation and verification coverage for the requested interface edits.
- Exact error: searching the presumed `tests` directory returned `The system cannot find the file specified. (os error 2)`.
- Impact: application matches remained available, but verification discovery needed a separate pass.
- Cause: this repository keeps acceptance harnesses under `scripts`, and has no `tests` directory.
- Recovery: discovered existing `scripts/*.mjs` files with `rg --files` and inspected those harnesses.
- Prevention: discover verification paths first; use `scripts` for this repository.

## Recurrence: unique cart count investigation

- Date: 2026-11-10.
- Context: locate cart count rendering, then investigate broader acceptance failures.
- Exact errors: wildcard path arguments `app/views/layout*` and `app/helpers*` returned `The filename, directory name, or volume label syntax is incorrect. (os error 123)`; searching the presumed `app/core/auth.php` returned `The system cannot find the file specified. (os error 2)`.
- Impact: those paths were not searched, requiring targeted follow-up discovery.
- Recovery: searched existing directories for `cart_count` and `data-cart-count`, and inspected the actual authentication controller. `rg --files app/core` confirmed the core filenames.
- Prevention: discover paths before naming them, pass existing directories to `rg`, and use `-g` for filename filters rather than literal wildcard paths.

## Recurrence: public vendor application layout

- Date: 2026-11-10.
- Reading `app/views/layout.php` failed with `Cannot find path ... because it does not exist.` A wildcard path argument to `rg` also produced an invalid path diagnostic.
- Recovery: `rg --files econsave/app/views` located `app/views/layouts/header.php` and `footer.php`. Search real directories with `rg -g '*.php'` instead of passing wildcard paths.
- Prevention: discover unfamiliar paths before reading; use native search glob flags for filename filtering.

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

## Related recurrence: presumed verification directories

- Date: 2026-11-03.
- Section 4.3 implementation inventory included presumed `econsave/tests` and `econsave/tools` directories in an `rg --files` call. The command returned exit code 1; those directories do not exist, while application and database files were listed successfully.
- Impact: there is no established test suite in those locations. Discover existing verification tooling before choosing paths; add a focused, self-contained acceptance harness only where needed.

## Related recurrence: PowerShell glob passed as an rg path

- Date: 2026-11-05.
- Context: consult notebook workflow incidents before completing three additional practical notebooks.
- Exact error: `rg: .agent-workflow\blockers\2026-11-05-*.md: IO error ... The filename, directory name, or volume label syntax is incorrect. (os error 123)`.
- Cause: the quoted wildcard was passed to `rg` as a literal Windows path rather than expanded into filenames.
- Recovery: pass the existing directory as the path and apply a glob with `rg -g '2026-11-05-*.md' ... .agent-workflow/blockers`, or read the known relevant incident files directly.
- Impact: the notebook inspection succeeded; only the incident search failed. No notebook content was changed.

## Recurrence: account-role design inspection

- Date: 2026-11-06.
- Context: locate the role labels and theme rules before recommending alternatives to account-specific colours.
- Exact error: `rg: econsave/app/helpers*: The filename, directory name, or volume label syntax is incorrect. (os error 123)`.
- Cause: a wildcard was supplied as a literal path to `rg` under PowerShell, and the presumed helper location was not verified.
- Impact: other valid search paths returned results, but the helper-path search was incomplete and the broad fallback produced excessive output.
- Recovery: search the verified `econsave/app/core/helpers.php` file with bounded symbol patterns; this located `role_label()`, `panel_name()` and `menu_links()`.
- Prevention: discover helper files first or search an existing directory with `-g '*helpers*.php'`; bound both file scope and matching context.

## Recurrence: revised account-system proposal

- Date: 2026-11-06.
- Context: inventory authentication, administrator provisioning and recovery configuration for a read-only implementation proposal.
- Exact symptoms: `rg: econsave/config: The system cannot find the file specified. (os error 2)` and `Get-ChildItem: Cannot find path ... econsave\config ... because it does not exist.`
- Impact: configuration coverage was incomplete; the other application, schema and script results remained usable. No application or database changes occurred.
- Cause: the delegated context mentioned `config/config.php`, and the initial inventory assumed it was directly under the application root.
- Recovery: read this existing incident and rediscovered `econsave/app/config/config.php` with `rg --files --hidden -g '*config*'`; subsequent inspection uses that confirmed path.
- Prevention: consult this note and discover configuration filenames before batching source searches. An approximate path in a task handoff is a hint, not evidence of a directory.
- A later routing inventory also presumed `econsave/public/.htaccess`; `rg` returned `The system cannot find the file specified. (os error 2)`. Recovery uses the verified `app/core/router.php`, `public/index.php`, and documented Apache mapping instead. Do not assume an Apache rewrite file exists inside `public/`.

## Recurrence: pull request preparation

- Date: 2026-11-06.
- Context: inventory repository instructions, ignore rules and pull request templates.
- Symptoms: `rg: .github: The system cannot find the file specified. (os error 2)` and `Get-Content` reported that the root `.gitignore` does not exist.
- Cause and impact: conventional GitHub configuration paths were assumed without discovery; other repository inspection succeeded, and there is no root template or ignore file to read.
- Recovery: use the root directory inventory and existing-file discovery; prepare a PR description from the actual changes and verification scripts.
- Prevention: check optional configuration paths with `Test-Path` or discover them with `rg --files --hidden` before reading or passing them as search roots.
- A subsequent notebook-incident search repeated the quoted-path wildcard error (`os error 123`). The existing PowerShell-glob guidance applies: pass `.agent-workflow/blockers` as the search root and select dates with `-g '2026-11-05-*.md'`; do not put the wildcard in a path argument.

## Recurrence: registration-only email verification

- Date: 2026-11-10.
- Context: locate verification rules before moving them into account creation.
- Symptoms: `rg` reported missing `routes` and `config` directories (`os error 2`) and an invalid literal `README*` path (`os error 123`).
- Cause: conventional directory names and shell wildcard expansion were assumed before file discovery.
- Impact: that search was incomplete; application-file matches were still returned.
- Recovery: used `rg --files --hidden`, confirmed configuration under `app/config`, and scoped subsequent searches to existing paths.
- Prevention: discover optional paths first and select filenames using `rg -g` rather than wildcard path arguments.
