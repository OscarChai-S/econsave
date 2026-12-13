# Gmail SMTP fixture omitted challenge-response authentication

- Date: 2026-11-10.
- Context: verify the Gmail transport through a loopback SMTP server with mandatory STARTTLS and certificate validation.
- Exact symptom: the first encrypted submission failed with numeric transport diagnostics `curl 67, SMTP 500`.
- Impact: the fixture rejected authentication before the positive delivery assertion could pass.
- Confirmed cause: the fixture accepted only `AUTH PLAIN` with an initial response. The installed cURL client first sends `AUTH PLAIN` and waits for the server's `334` challenge.
- Recovery: implemented both authentication forms in the synthetic server. The initial twelve transport checks then passed; later checks also confirmed rejection of untrusted certificates.
- Security: credentials are synthetic, and TLS and certificate validation remain enabled. Transport diagnostics contain numeric codes without provider responses or credentials.
- Prevention: exercise the SMTP authentication exchange used by the actual installed client, including challenge-response and initial-response forms.
