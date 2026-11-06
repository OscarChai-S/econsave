# WIS-01 alias retains another application's rewrite base and root URLs

- Date: 2026-11-03
- Context: diagnose a second local Apache alias mounted at `/WIS-01`, alongside `/econsave`.
- Status: causes verified through source inspection and local HTTP checks; configuration and application changes are proposed.

## Symptom and impact

The WIS-01 homepage and its explicit `index.php` URL both return HTTP 200. However, the shared header emits asset and navigation URLs at the server root rather than under the project's alias:

| Requested path | Actual status | Expected status |
| --- | --- | --- |
| `/css/app.css` | 404 | 200 |
| `/WIS-01/css/app.css` | 200 | 200 |
| `/js/app.js` | 404 | 200 |
| `/WIS-01/js/app.js` | 200 | 200 |
| `/page/demo1.php` | 404 | 200 |
| `/WIS-01/page/demo1.php` | 200 | 200 |

The alias therefore serves the project, but the rendered page requests missing resources and its navigation leaves the project mount. An unknown path under `/WIS-01` returns a 404 page titled `Page not found`.

## Confirmed causes

- The Apache configuration for WIS-01 retains `RewriteBase /econsave/` and the other application's `index.php?url=...` rewrite rule.
- WIS-01's `app/_head.php` contains paths such as `/css/app.css`, `/js/app.js`, `/`, and `/page/demo1.php`. These resolve at the host root.
- The inspected application uses separate PHP pages and a shared header. Its homepage does not implement the other application's front-controller routing.

Personal filesystem paths are intentionally omitted.

## Troubleshooting and results

- Checked that the alias target contains `index.php`, CSS, JavaScript, images, and separate demo pages.
- Requested the homepage, explicit entry file, and an unknown path using `Invoke-WebRequest` with redirects disabled.
- Compared the actual root URLs emitted by the header with the corresponding alias-prefixed URLs. Only the prefixed assets and demo page returned HTTP 200.
- Inspected the relevant Apache alias block and shared header to confirm both mismatches.
- The other project is outside this repository's writable roots. Read-only diagnosis was sufficient; no out-of-workspace write was attempted.

## Proposed workaround and remaining limitation

Use a simple Alias and Directory block with `DirectoryIndex index.php` for this application; remove the copied front-controller rewrite section. If a front controller is deliberately introduced later, its rewrite base must match `/WIS-01/` and its PHP entry point must actually interpret the rewritten route.

Prefix site-local asset, navigation, form, redirect, and JavaScript request URLs with `/WIS-01` as applicable, preferably through one shared application base path. Keep external CDN URLs unchanged.

Restart Apache after its configuration changes and repeat the HTTP checks, then follow the rendered links to verify that their generated URLs also use the project prefix. The proposed edits have not been applied or validated.

## Follow-up: configuration-only operation

- Date: 2026-11-03.
- The user requires an option that preserves the PHP files.
- Give WIS-01 its own origin root through a dedicated local port and a VirtualHost with its DocumentRoot pointing to the project's `app` directory. For example, use `http://localhost:8081/`, making `/css/app.css` and `/page/demo1.php` address the existing files directly.
- Replace the WIS-01 alias and its Directory block with the dedicated-port configuration, retaining the separate Econsave alias.
- A local listener check found no listener on port 8081 at the time of inspection.
- Apache's existing configuration was successfully inspected with an approved read-only `httpd.exe -S` execution outside the sandbox. The sandboxed form incorrectly rejected the external project's directory; see `2026-11-03-apache-config-check-sandbox-directory-error.md`.
- Passed the proposed `Listen 127.0.0.1:8081` and matching VirtualHost/Directory directives to an approved `httpd.exe -S` invocation using separate `-c` arguments. Apache accepted the candidate and reported `127.0.0.1:8081 localhost` with exit code 0. This validates configuration parsing without editing the installed configuration, restarting Apache, or claiming an HTTP test of the new port.
- A separate local hostname is another possible origin-root solution but may require operating-system hostname configuration; the dedicated-port option needs only Apache configuration.
- No PHP, Apache configuration, or running-service changes were made.

## Follow-up: Econsave on another local port

- Date: 2026-11-03.
- Econsave's `app/config/config.php` appends `/econsave` to the request's protocol and HTTP host. Serving it directly at an origin root without accounting for that prefix would misalign generated URLs.
- A configuration-only option is to retain the global Econsave Alias and Directory/rewrite block, then add a VirtualHost on `127.0.0.1:8082` with `ServerName localhost` and `RedirectMatch ^/$ /econsave/`. The application remains at `/econsave/` on the new port; its generated host includes the requested port.
- No listener was found on port 8082 during inspection.
- The proposed Listen, VirtualHost, ServerName, and RedirectMatch directives passed an approved read-only `httpd.exe -S` check supplied through `-c` arguments. Apache reported both the user's saved WIS-01 virtual host on 8081 and the proposed Econsave virtual host on 8082.
- This confirms parsing only. The proposed Econsave port has not been activated or tested over HTTP.

## Prevention

Before copying Apache configuration between applications, identify each application's entry point and routing model. Verify the homepage, one stylesheet, one script, and one nested page using the exact URLs emitted in its HTML. An alias maps inbound URLs; it does not modify URLs embedded in a page.
