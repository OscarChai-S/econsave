# PowerShell treats an intentionally un-followed redirect as an error

- Context: inspect anonymous access to the protected development outbox without following login redirects.
- Symptom: `Invoke-WebRequest -MaximumRedirection 0` emitted `The maximum redirection count has been exceeded`, while the response still exposed the expected HTTP 302.
- Impact: an intended authorization redirect looked like a failed smoke test.
- Recovery: use Node fetch with `redirect: 'manual'` for subsequent status-only probes. The isolated HTTP harness already verifies anonymous outbox redirection and non-admin denial.
- Prevention: distinguish an expected redirect from request failure; use an HTTP client with an explicit no-follow response mode when checking authorization.
