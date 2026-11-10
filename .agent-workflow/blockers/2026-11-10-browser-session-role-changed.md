# Shared browser session changed role during verification

- Date: 2026-11-10.
- Context: reload the existing support inbox tab to inspect the updated administrator navigation and filters.
- Observable symptom: the initial page showed an administrator session; after reload, the same URL returned “No access” and identified a vendor session.
- Impact: the shared localhost tab could no longer verify administrator-only UI.
- Likely cause: another browser interaction changed the shared application's authenticated session during the task. The role guard correctly denied access.
- Recovery: use the existing acceptance harness's isolated database/server and a separate browser tab on its loopback origin, with disposable fixture accounts. Preserve the live account and data.
- Prevention: use isolated acceptance origins and accounts for role-sensitive visual checks when the user's browser session may be changing concurrently.
