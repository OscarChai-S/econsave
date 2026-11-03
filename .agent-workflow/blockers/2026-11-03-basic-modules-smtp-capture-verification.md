# Explicitly empty sendmail_path bypasses native Windows SMTP

- Date: 2026-11-03.
- Status: resolved; native SMTP capture and the complete acceptance harness now pass.
- Context: verify Section 4.3 password recovery through a temporary PHP web server, isolated MySQL schema and loopback SMTP capture, without sending external email.
- Symptom: the first 43 checks passed, then the harness raised `AssertionError: native PHP mail delivers reset message into local SMTP capture`.
- Impact: profile photos, member details, product/cart/order flows and password updates are verified; recovery delivery needs further diagnosis before it can be claimed.
- Initial evidence: native PHP `mail()` exists, `sendmail_path` is empty, and the harness supplies loopback SMTP host/port to its temporary PHP process. The failed assertion alone does not identify whether no message arrived or the captured subject differed.
- Recovery in progress: add bounded, non-sensitive transport diagnostics, inspect the capture/response and retry. Temporary databases, servers and recorded upload fixtures are cleaned in `finally`.
- Prevention: report message counts and transport acceptance independently of subject/body assertions; never print captured reset tokens or emails in diagnostics.

## Confirmed cause and recovery

- A minimal CLI-only probe reproduced the problem independently of the application: `mail()` returned `true`, but the loopback capture observed zero connections when PHP was started with `-d sendmail_path=`.
- The temporary web runtime's SMTP port matched the capture port, the saved token belonged to the intended fixture, and configuration validation passed. These observations ruled out invalid accounts, throttling and mismatched ports.
- Removing only the explicitly empty `sendmail_path` override made the minimal probe connect to SMTP and transfer 224 bytes successfully. On this Windows PHP build, an explicitly empty setting differs from leaving the transport setting unset.
- Workaround: use `-d SMTP=127.0.0.1 -d smtp_port=<capture port>` with the existing unset/commented `sendmail_path`. The harness and recovery documentation now follow this validated configuration.
- Do not treat `mail() === true` as delivery evidence. Require actual capture/receipt and keep the capture transport confined to loopback.
- The complete acceptance harness subsequently passed 63 checks, including actual captured delivery, token expiry, single use, session invalidation, request throttling and failure cleanup. A runtime preflight now rejects configured sendmail transports rather than risking a different delivery path.
- Final verification passed 64 checks after adding actual CLI probe delivery into the capture without creating a reset token. Temporary diagnostics were removed, configuration-probe errors remain bounded, and no captured messages or tokens are written to repository files.
