# Password recovery configuration and demonstration

Recovery uses the shared mail component. External delivery requires private credentials or a configured PHP transport; no sending account or credentials are included. For the selected Gmail integration, follow [Gmail setup](gmail-email.md). See [customer-features.md](customer-features.md) for `ECONSAVE_MAIL_MODE` and optional private local capture.

Email self-service is for customers. Vendors/staff use administrator-reviewed username access requests; administrators have peer-admin and explicitly configured owner recovery. See [account-system.md](account-system.md) for these flows, administrator notifications and local owner recovery. A sender/support address does not grant access to other accounts or enable privileged email login.

## Configure the web runtime

For Gmail, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\configure-gmail.ps1` from the repository root and enter the sending address and Google App Password locally. This sets up the shared Gmail transport for signup verification and recovery without modifying XAMPP's mail settings. Private-file changes take effect on the next request. Set the canonical application URL as described below and confirm controlled-mailbox receipt.

For an existing PHP mail relay, use the following alternative:

1. Apply database migration `005` if `password_reset_tokens` is missing. Fresh installations already include it.
2. Configure PHP's mail transport in the `php.ini` actually loaded by Apache. On Windows, `SMTP` and `smtp_port` can target a local, unauthenticated SMTP relay. For an authenticated or TLS mail provider, configure an appropriate sendmail-compatible transport/relay and `sendmail_path`; supply your own provider settings and credentials outside the repository.
3. Set these environment variables for the process running PHP:

   | Variable | Value |
   | --- | --- |
   | `ECONSAVE_RESET_MAIL_ENABLED` | `1` |
   | `ECONSAVE_MAIL_FROM` | An authorized sender email address |
   | `ECONSAVE_PUBLIC_URL` | The canonical application URL, including `/econsave`, without a trailing slash |

4. Use HTTPS in deployment. HTTP is accepted only for `localhost`, `127.0.0.1` or `[::1]`. Reset links use the configured canonical URL, not the request's Host header.
5. Restart Apache after changing its environment or PHP configuration. A CLI process can have different settings; verify both CLI and web delivery.

Run `C:\xampp\php\php.exe --ini` to locate the CLI configuration. The following probe validates the application settings; with a recipient argument it submits a harmless message through the selected shared transport without creating a reset token:

```powershell
C:\xampp\php\php.exe econsave/scripts/check-reset-mail.php
C:\xampp\php\php.exe econsave/scripts/check-reset-mail.php controlled-mailbox@example.test
```

Use an address you control. A successful transport submission means acceptance; confirm receipt separately. When submission fails, recovery invalidates that token and logs a generic diagnostic. Public responses remain identical for eligible, unknown and suspended accounts.

## Local verification without real delivery

Use a loopback SMTP capture service and point the verification PHP process at it, for example with `-d SMTP=127.0.0.1 -d smtp_port=2526` on Windows. Leave `sendmail_path` unset/commented out for the native Windows SMTP transport. Do not pass `-d sendmail_path=`: on the verified Windows PHP build this returns success without contacting SMTP. These process options do not modify the installed `php.ini` or Apache.

The repository's `scripts/verify-basic-modules.mjs` starts its own loopback SMTP capture and temporary PHP server, runs the real registration/login/reset routes against an isolated database, and deletes its fixtures afterward. It needs Node.js, Windows PHP with native SMTP transport and `pdo_mysql`/`fileinfo`, and a running local MySQL account allowed to create and drop a temporary verification database. It uses no external mail service:

```powershell
node econsave/scripts/verify-basic-modules.mjs
```

Set `ECONSAVE_PHP` if PHP is not at `C:\xampp\php\php.exe`. Database environment overrides are documented in the root README. Run the harness against a local development database server. The temporary database uses a random `econsave_verify_...` name; the installed `econsave_db` data is untouched.

For manual demonstration, request a reset for a disposable registered account, open the captured message privately, follow the link, and choose a new password. Confirm the old password fails, the new one logs in, a previously authenticated session must log in again, and the same link cannot be used twice. Expired links must also fail. Do not publish captured messages or reset tokens.

The application stores only SHA-256 token hashes, expires links after 30 minutes and consumes all of an account's links after a successful reset. Customer and owner recovery allow one request per email every 60 seconds, up to five requests per hour per email or requester address. Requests for unknown or suspended accounts and failed mail submissions count toward these limits. A throttled request returns HTTP 429 with a `Retry-After` header. The reset URL is moved into the session before rendering, and reset pages send `Referrer-Policy: no-referrer`.
