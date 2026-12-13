# Real mailbox delivery has no configured transport

- Date: 2026-11-10.
- Context: investigate why signup emails do not arrive in an external mailbox after restoring the documented localhost demonstration configuration.
- Exact symptom: the shared-mail probe reports `mail_mode=local`, `native_smtp_is_loopback=yes`, and `sendmail_transport_configured=no`. The local delivery branch saves private capture files and does not contact an external mail server.
- Impact: local verification demonstrations work, but no email can reach a real inbox through this configuration.
- Confirmed cause: the available configuration selects capture, and no external sending provider or relay has been configured for the application. Restoring local capture fixed the disabled request button but did not establish inbox delivery.
- Troubleshooting: inspected the shared mail branch and PHP transport flags without printing credentials, recipients, or captured links.
- Follow-up evidence: the installed XAMPP sendmail settings file exists, but a presence-only probe found no configured provider host, authentication username or authentication secret. The selected sender is a `.test` address, and PHP has no sendmail transport enabled. No configuration values or secrets were printed.
- Remaining limitation: real inbox delivery requires an authorized sender and a working mail-provider transport. Merely changing the mode to `php` cannot establish provider authentication or prove receipt.
- Prevention: distinguish local capture from real delivery in setup and verification results; confirm actual controlled-mailbox receipt before declaring inbox delivery working. Keep provider credentials outside tracked files and chat.

## Gmail integration follow-up

- The user selected Gmail. Implemented authenticated SMTP through installed PHP cURL, mandatory STARTTLS, certificate/hostname validation and explicit failure without local fallback.
- Added a local setup helper that accepts the sending address and a hidden Google App Password, then writes ignored private configuration. No credentials are requested through chat or included in tracked files.
- Verification: fifteen Gmail transport/setup checks, 103 customer-feature checks and 255 basic/account checks pass with synthetic credentials, disposable databases and loopback mail. Missing Gmail settings explicitly create no database account.
- Presence-only runtime probe confirms Gmail is selected, the configured cURL CA file exists, and actual Gmail credentials have not yet been supplied. No secret or sending address was printed.
- Remaining limitation: the operator must enter their own Gmail settings locally and confirm receipt in a controlled inbox. No external email has been sent, so real inbox delivery is not yet established.
- Prevention: preserve private settings in the active installation, check configuration with the mail probe and confirm receipt before treating setup as complete.
