# Browser verification invocation had an extra closing parenthesis

- Date: 2026-11-03.
- Context: inspect rendered navigation styles and open the guest account menu after a scoped header change.
- Intended action: reload the existing tab, read computed styles, and verify visible menu links.
- Exact error: `Unexpected token: ')'`.
- Impact: the JavaScript invocation failed to parse, so no browser actions in that invocation ran.
- Cause: an extra closing parenthesis after the nested `nodeRepl.write(await tab.playwright.evaluate(...))` expression.
- Recovery: corrected the closing parentheses and reran the invocation. It returned navigation links without underlines, the named active highlight, and a guest menu containing Settings and Login.
- Prevention: keep nested evaluation calls short, separate larger reads from UI actions, and check delimiter balance before sending a multi-action browser invocation.
