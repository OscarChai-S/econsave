# Gmail rejects the configured sending-account login

- Date: 2026-11-10.
- Context: the operator saved Gmail settings with the local helper, reloaded signup and still received the failed-verification-email message.
- Exact symptom: the web server's shared-mail diagnostic reports `Gmail transport did not accept a message (curl 67, SMTP 535)`.
- Impact: no verification email is accepted and signup creates no database account.
- Confirmed cause: the SMTP server rejects the configured authentication. The saved configuration passes local format validation, so reloading or resetting signup alone does not resolve this failure.
- Troubleshooting: inspected only presence flags, configuration readiness and redacted mail diagnostics. Gmail mode is selected, credentials are present and the sender is a managed/custom-domain address. No account identifier, password or token is recorded here.
- Remaining uncertainty: rejected authentication can result from incorrect account credentials, an App Password generated for a different account, an ordinary password, or account policy restrictions. The numeric rejection alone does not distinguish these cases or establish the custom domain's email provider.
- Required recovery: enter an authorized Google sending account and the App Password belonging to that same account through the local helper, then confirm controlled-mailbox receipt. The signup recipient may differ from the sending account.
- Prevention: make setup guidance explicit that saving a syntactically valid configuration does not test SMTP authentication or delivery. Distinguish sender credentials from the customer's recipient address. Keep credentials out of chat, tracked files and diagnostic output.
- Recurrence: after the settings were replaced and signup was retried, five recent shared-mail diagnostics still reported `curl 67, SMTP 535`; configuration format checks remained successful. No additional live authentication attempt or message was sent during this follow-up.
- Operator clarification: the operator asked what the Google App Password should be. Explain that Google generates it after 2-Step Verification is enabled and that it is separate from the normal account or application-login password. This question does not establish which password had previously been entered.
- Verified reference: Google's official account-help article `185833` loaded successfully and confirms generation, 2-Step Verification and possible work/school account restrictions. The operator must complete credential generation locally; no secret is requested in chat.
