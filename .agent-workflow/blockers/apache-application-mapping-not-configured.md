# Apache application mapping has not been configured

- Date: 2026-11-03
- Status: open
- Context: explain how to run the existing development checkout with XAMPP's Apache.

## Symptom and impact

Apache and the database service are running. Apache's document root is the standard XAMPP `htdocs` directory, while the checkout is in a separate development directory. No application alias appears in the checked main, virtual-host, or XAMPP Apache configuration files.

The repository contains neither a top-level web entry point nor the rewrite configuration needed by its generated application URLs. Starting the services alone does not establish the expected `/econsave` mount.

## Likely cause

The README assumes that moving the application into `htdocs` is sufficient, but the actual entry point is in `econsave/public/index.php`, and the application router reads `$_GET['url']`. The public-directory mapping and route translation were omitted from the documented setup.

## Checks and results

- Confirmed the configured document root and included virtual-host configuration.
- Confirmed Apache's rewrite module is enabled.
- Checked the main, virtual-host, and XAMPP-specific configuration for an application mapping; none was found in those files.
- Confirmed the application's fixed `/econsave` mount and front-controller route parameter.
- No Apache configuration, service state, or application source was changed during these checks.

## Workaround and prevention

Add an exact `/econsave` alias pointing to the checkout's `econsave/public` directory, grant local access, and configure per-directory rewriting to `index.php?url=...` for paths that are not existing files or directories. Use `RewriteBase /econsave/` when the public directory is served through an alias. Restart Apache after applying configuration changes.

Document and validate this mapping as part of first-time setup. Keep application code and database scripts outside the served public directory. The database schema must also be initialized separately.

## Follow-up: storefront navigation changes

- Date: 2026-11-03.
- A read-only check of the README's expected `htdocs` application directory failed with `Cannot find path ... because it does not exist.`
- The active browser nevertheless shows the application under its expected localhost mount; absence of the physical `htdocs` directory does not establish that routing is broken.
- Use the existing application's HTTP response and Apache alias configuration to identify the served checkout. Do not assume the README's copy-based setup or create a second installation for verification.

## Recurrence during shop price-filter verification

- Date: 2026-11-06.
- A read-only check of the README's expected `htdocs` application directory again returned `Cannot find path ... because it does not exist.`
- The active shop page and a direct HTTP request for the updated stylesheet both succeeded. The stylesheet response included the new price-filter selectors, confirming that the running application serves the checkout's changes without that physical directory.
- No directory copy, routing change, service restart or alternate installation was needed. Prefer the established HTTP mount over checking the README's legacy physical location.
