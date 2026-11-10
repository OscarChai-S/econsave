# Installed demo vendor username differed from the fresh-install seed

- Date: 2026-11-10.
- Context: verify requested navigation, footer, and Sell-page removals in the existing local browser.
- Intended action: restore the vendor preview after the shared browser session ended. Shared-session changes are recorded separately in `2026-11-10-browser-session-role-changed.md`.
- Symptom: one login with the current seed file's vendor username and documented demonstration password returned `Incorrect username/email or password.`
- Impact: authenticated desktop and mobile verification paused until the installed demonstration account was identified.
- Confirmed cause: the installed vendor account retained a migration-generated username rather than the username in the fresh-install seed.
- Troubleshooting: did not repeat the failing login or change any credentials. A read-only database check compared active vendor password hashes with the documented seed password and returned only matching usernames.
- Recovery: logged into the confirmed existing demonstration account; the vendor dashboard loaded with the expected store and updated navigation.
- Prevention: distinguish upgraded local installations from fresh seed data. Check the installed demonstration username before automated login, avoid repeated guesses that can trigger temporary blocking, and never log credentials, password hashes, or account identifiers in incident notes.
