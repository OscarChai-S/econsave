# Menu interaction immediately after navigation showed no state change

- Date: 2026-11-03.
- Context: verify the guest account menu on the login page after navigating from Shop.
- Intended action: open Account and settings as soon as the new document appeared.
- Observable symptom: the first click returned successfully, but the accessibility snapshot and screenshot still showed the menu closed; a subsequent attribute read returned `aria-expanded="false"`.
- Impact: the immediate snapshot did not establish menu behavior and required another observation before retrying.
- Likely cause: document or application-script readiness during navigation; the precise cause is unconfirmed.
- Troubleshooting: inspected browser warnings and errors; none were returned. Confirmed the menu remained closed before retrying the semantic click.
- Recovery: the subsequent click opened the menu, with Settings and Login visible and Password recovery absent.
- Prevention: wait for the new document's load state before testing controls initialized by the footer script. Inspect state after an ineffective action rather than repeating the action blindly or switching to coordinates.
