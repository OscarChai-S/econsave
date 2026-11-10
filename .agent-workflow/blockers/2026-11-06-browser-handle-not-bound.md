# Browser selection did not create a local browser variable

## Recurrence: failed tab assignment

- Date: 2026-11-10.
- Context: recover a browser tab binding after the initial URL-only call failed.
- Exact error: `tab is not defined`.
- Cause: the failed initial declaration did not leave a usable binding, and the recovery call assigned to the absent variable.
- Impact: the browser was selected and page state was returned, but the local handle was unavailable.
- Recovery: explicitly declared a new `authTab` binding with the browser option; navigation and accessibility inspection succeeded.
- Prevention: after an initialization failure, declare a fresh named handle instead of assuming the previous assignment completed.

- Date: 2026-11-06.
- Context: inspect viewport documentation while verifying a shop filter through the computer-use JavaScript session.
- Intended action: use `browser.capabilities.get('viewport')` after binding a tab.
- Exact error: `browser is not defined`.
- Impact: the remaining documentation and screenshot operations in the invocation did not execute.
- Cause: `cua.getTab(...)` selected the browser internally and created the assigned tab handle, but did not create a JavaScript variable named `browser`.
- Recovery: assign `var browser = await agent.browsers.get(...)` using the selected browser's actual inventory ID. Viewport documentation, reload, accessibility inspection and screenshots then succeeded.
- Prevention: distinguish implicit browser selection from local variable assignment. Use only handles explicitly assigned in the current JavaScript session, especially after a kernel reset.
