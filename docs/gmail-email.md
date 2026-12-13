# Gmail email delivery

Verification, password recovery and account notifications share the Gmail SMTP transport. Selecting Gmail requires a sending account and Google App Password; the repository contains no real credentials. Until those settings are supplied, the application reports the missing configuration and creates no new customer database account.

## Set up the sending account

1. Enable Google 2-Step Verification on the account used to send application emails.
2. In that account's Google security settings, generate an App Password for Econsave. Use the 16-character App Password when prompted, rather than the normal Google password. Some managed accounts and security configurations do not offer App Passwords; check Google's account guidance if the option is missing.
3. Open a local PowerShell terminal and run the following command from the repository root:

   ```powershell
   powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\configure-gmail.ps1
   ```

4. Enter the sending address, then enter the App Password at the hidden prompt. Spaces in Google's displayed App Password are accepted. Keep credentials out of chat, screenshots, shell command arguments and source files.

The command saves `mail_mode`, `username` and `app_password` to private `storage/gmail-config.json`. The file is ignored by Git and must remain outside the public document root. Restrict access to the application operator and PHP runtime. The process-specific execution-policy option permits this local setup script without changing the machine or user policy.

Saving settings checks their format; it does not authenticate with Google or confirm delivery. The sending address must be a Google mailbox, including an eligible Google Workspace mailbox, and its App Password must belong to that exact account. The customer's signup email is the recipient and may use another provider or address.

Reload signup after saving the settings and request a fresh verification email. PHP reads the private configuration on each request, so editing this file does not require an Apache restart. Moving or cloning the repository does not copy these private credentials; run the helper in the active application directory.

## Configuration and transport

| Setting | Purpose |
| --- | --- |
| `ECONSAVE_MAIL_MODE=gmail` | Explicitly select Gmail; overrides private configuration |
| `ECONSAVE_GMAIL_USERNAME` | Sending account; overrides the private `username` |
| `ECONSAVE_GMAIL_APP_PASSWORD` | Google App Password; overrides the private `app_password` |
| `ECONSAVE_GMAIL_CONFIG` | Optional absolute path to a private JSON configuration file |
| `ECONSAVE_MAIL_FROM` | Optional sender override; must match the Gmail sending account |
| `ECONSAVE_PUBLIC_URL` | Canonical application URL for account emails. HTTPS is required outside loopback. |

### Signup from another device

With the default `http://localhost/econsave` or `https://2013assignment.tailded2c7.ts.net/econsave/` as the canonical URL, signup and resend emails include both addresses. On a phone or another computer, use the HTTPS link. Use localhost only on the computer running the signup server. Select **Verify email address** once within 30 minutes. Both links use the same single-use token.

Both addresses must reach the same application, pending registration storage and database. A signup on an independent local checkout cannot be confirmed on another server. For a hosted demo, deploy the updated code and start signup on the hosted site. A different canonical URL gets only its own verification link. Password reset emails always use the canonical URL alone.

The JSON file's `mail_mode` takes precedence over `storage/local-config.php`; environment settings take precedence over both files. Remove an old explicit mail-mode or sender environment override if it conflicts with Gmail. Environment changes require restarting the relevant PHP runtime.

The transport connects to `smtp.gmail.com` on port `587`, authenticates with the complete sending address and App Password, and requires STARTTLS. PHP cURL must support SMTP and TLS, with a working certificate trust store; `mbstring` is also an application prerequisite. Certificate and hostname validation remain enabled. Gmail mode does not use PHP `mail()`, a local SMTP relay or XAMPP sendmail settings, and it never falls back to local capture after an error.

An invalid configuration or rejected SMTP submission creates no customer database account. Signup details remain temporary until the recipient confirms a valid link; see [customer verification](customer-features.md#customer-email-verification). Existing accounts are preserved.

## Check delivery

From the repository root, validate the configuration without sending anything:

```powershell
C:\xampp\php\php.exe scripts/check-reset-mail.php
```

To send a harmless probe, add an email address you control:

```powershell
C:\xampp\php\php.exe scripts/check-reset-mail.php controlled-recipient@example.com
```

The probe creates no account or reset token. After Gmail accepts a message for processing, check the controlled inbox and Spam folder for receipt. Submit a new signup using the controlled address and verify that the customer account appears only after confirming the received link. Request a password reset for that account, complete it using the received link, sign in with the new password and verify that the reset link cannot be reused. If the canonical URL uses `localhost`, open the reset link on the XAMPP host.

If the probe fails, check the sending address, App Password and whether an explicit environment override selects another mode. If the Google account password changes, generate a replacement App Password. Check that outbound port 587 is reachable and that PHP's certificate trust store is configured. Transport logs contain a generic failure with numeric cURL/SMTP codes and omit credentials and recipient addresses.

`curl 67, SMTP 535` in the transport log means the server rejected authentication. Reloading signup cannot repair that rejection. Generate an App Password while signed into the exact sending Google account, then rerun the setup helper to replace its settings. A normal account password or an App Password from another account will not authorize this sender. If a managed account restricts App Passwords, use an authorized Gmail sending account or ask the account administrator about permitted authentication. This failure still creates no customer database account.

## Automated verification

```powershell
node scripts/verify-gmail-mail.mjs
node scripts/verify-customer-features.mjs
node scripts/verify-basic-modules.mjs
```

On November 10, 2026, these suites passed 15 Gmail checks, 103 customer-feature checks and 255 basic/account checks. Gmail checks use synthetic credentials and a loopback server with verified TLS; account suites use disposable databases and private capture or loopback SMTP. Coverage includes missing credentials, setup-file loading, encrypted submission, untrusted certificate rejection, authentication/message rejection, and failure without a database account. These checks send no external email and do not establish real Gmail inbox receipt.

## Issue #10 verification

On November 24, 2026, the active XAMPP web runtime loaded the private Gmail settings and passed application configuration checks. An authentication-only PHP check using the same settings and certificate-verified STARTTLS received Gmail SMTP `235`. The check used no recipient and submitted no message. The November 10, 2026 SMTP `535` was a historical authentication failure.

The same day, all 15 Gmail transport checks, 103 customer-feature checks and 255 basic/account checks passed in an isolated snapshot, including account creation after signup confirmation and rejection of a reused password reset link. Real signup and password reset inbox receipt still require an authorized controlled mailbox.

## Provider references

- Google App Passwords: `https://support.google.com/accounts/answer/185833?hl=en`
- Google SMTP settings for applications: `https://knowledge.workspace.google.com/admin/gmail/send-email-from-a-printer-scanner-or-app?hl=en`
- libcurl mandatory SMTP TLS example: `https://curl.se/libcurl/c/smtp-tls.html`
