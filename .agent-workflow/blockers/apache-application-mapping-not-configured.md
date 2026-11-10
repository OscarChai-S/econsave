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

## Recurrence: application base URL disagrees with the configured alias

- Date: 2026-11-10.
- Context: diagnose the Apache `404 Not Found` screenshot for `http://localhost/web-based/econsave/`.
- Exact reproduction: `curl.exe --silent --show-error --max-time 10 --output NUL --write-out 'HTTP %{http_code}\n' http://localhost/web-based/econsave/` returned `HTTP 404`.
- Confirmed cause: the active Apache virtual-host configuration maps `/econsave` to the checkout's `econsave/public` directory, while `econsave/app/config/config.php:8` defines `BASE_URL` with `/web-based/econsave`. Apache's main document root remains the standard XAMPP `htdocs` directory.
- Impact: the reported address returns Apache's error page. The working `/econsave/` page also generates stylesheet and script URLs under the incorrect prefix, so changing only the address leaves its generated links broken.
- Checks: `/econsave/` returned HTTP 200 and the Econsave Marketplace title. `/econsave/assets/css/style.css` returned HTTP 200; `/web-based/econsave/assets/css/style.css` returned HTTP 404. The working page's HTML referenced CSS and JavaScript under `/web-based/econsave`.
- Resolution identified: keep `BASE_URL` aligned with Apache's existing `/econsave` alias and browse `http://localhost/econsave/`. The source and server configuration were left unchanged because this request was for diagnosis.
- Prevention: verify both the page URL and its generated asset URLs after changing a base URL. A repository's parent directory name does not automatically become part of its Apache URL. Reuse the established alias rather than assuming that the checkout's physical path is a public route.

## Recurrence: repository flattening leaves Apache pointing at the old public directory

- Date: 2026-11-10, subsequent diagnosis after the user reported changed files.
- Intended action: recheck the application configuration and reproduce the current webpage-access failure.
- Observable symptoms: reading `econsave/app/config/config.php` returned `Cannot find path ... because it does not exist`. `/econsave/` now returns `HTTP 403`; `/web-based/econsave/` still returns `HTTP 404`.
- Confirmed cause: the application directories moved to the repository root. The actual front controller is now `public/index.php`, and `app/config/config.php` already defines the correct `/econsave` base URL. Apache's configured alias and matching Directory block still point to the former `econsave/public` directory.
- Evidence: Apache's error log records `AH01630: client denied by server configuration` for the old public path. Repository inventory shows the new root `app` and `public` directories; the old `econsave` directory contains only runtime storage. The existing `2026-11-10-upstream-flattened-ignored-storage.md` incident independently records the upstream flattening.
- Impact: the correct browser URL cannot reach the relocated application. Editing `BASE_URL` again would not repair the stale Apache filesystem mapping.
- Resolution identified: in the existing XAMPP `conf/extra/httpd-vhosts.conf`, change both the `/econsave` Alias target and its Directory path from the checkout's `econsave/public` to its root `public` directory. Preserve the existing access and rewrite directives, then restart Apache and verify `/econsave/` and its assets.
- Remaining limitation: this request was for diagnosis, so Apache configuration and runtime data were not modified. The separate flattening incident describes runtime configuration and storage that also require deployment attention.
- Prevention: treat a repository directory restructure as a deployment change. Update the Apache filesystem mapping while retaining the intended public URL, and validate the front-controller file exists before restarting the service.
