# Google Workspace documentation redirect was unavailable

- Date: 2026-11-10.
- Context: compare current email-sending providers for real signup verification delivery.
- Exact symptom: the search-service connector returned `Failed to fetch ... (500)` for Google's official Workspace article `support.google.com/a/answer/176600`; its redirect to the Workspace knowledge site was reported as inaccessible and non-retryable.
- Impact: this article could not verify Gmail SMTP configuration during the comparison.
- Likely cause: the fetcher could not follow or access the migrated knowledge-site route; the underlying cause is unconfirmed.
- Recovery: the separate official Google Account app-password article loaded and verified 2-Step Verification and account restrictions. Resend, Brevo and AWS documentation also returned usable primary-source content.
- Prevention: distinguish explicit redirect failures from empty primary-web responses. Recommend only requirements supported by retrieved content and use the provider's available official account guidance when a migrated route fails.
