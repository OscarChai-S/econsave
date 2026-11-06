# JavaScript harness extraction assumed LF line endings

- Date: 2026-11-06.
- Context: execute the actual Favorites browser handler in a controlled test scope to verify overlapping clicks and network-error recovery.
- Symptom: `assert.ok(start >= 0 && end > start)` failed before the extracted handler ran.
- Impact: the new browser-handler regression checks did not execute in that attempt; prior HTTP/database checks remained valid.
- Confirmed cause: the Windows JavaScript source uses CRLF, while the extraction marker contained an LF newline.
- Recovery: normalize CRLF to LF in the in-memory source string before locating the handler. Do not rewrite the application file merely to support extraction.
- Prevention: normalize source-text line endings in cross-platform harnesses or locate symbols with line-ending-independent patterns.
