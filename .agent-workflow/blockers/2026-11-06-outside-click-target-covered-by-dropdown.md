# Outside-click verification targeted content covered by an open dropdown

- Date: 2026-11-06.
- Context: verify mobile dismissal of the combined account/settings menu using a local header fixture rendered from the application template.
- Intended action: click the page heading outside the menu after checking Escape and Enter.
- Observable symptom: the click navigated to the fixture's unimplemented `/order/history` route. The browser produced `ERR_HTTP_RESPONSE_CODE_FAILURE`, followed by `Blocked browser navigation by Browser Use URL policy` for its generated `data:text/html` error page. A subsequent accessibility observation repeated that generated-error-page block.
- Likely cause: at phone width the open dropdown physically covered the heading's click position; the actual hit target was the My orders link. The semantic locator did not establish an unobscured outside click.
- Impact: the outside-click assertion was interrupted. Earlier role rendering, rotation, Escape/Enter and mutually exclusive mobile menu checks remained valid.
- Recovery: direct navigation on the original tab also encountered its generated-error-page policy block. Creating a fresh tab in the same browser at the known fixture URL succeeded. Clicking the visible search field above the popup then verified outside dismissal: `aria-expanded` became `false` and focus moved to `header-q`.
- Prevention: choose an outside target from a fresh screenshot and verify it is not covered by the dropdown. Fixtures with intentionally limited routes should not be used to test destination navigation. Do not attempt to bypass the browser's URL policy or interact with the generated error page.
- Cleanup: the temporary viewport was reset and the recovered tab closed. Closing the original error-page tab through its wrapper repeated the policy block; it remains an unmarked, agent-created temporary tab subject to normal end-of-turn cleanup. No user-owned tab was closed.
