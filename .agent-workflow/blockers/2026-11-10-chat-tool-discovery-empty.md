# Chat tool discovery omitted available app tools

## Recurrence: progress-plan discovery

- Date: 2026-11-10.
- Context: look for the progress-plan tool described by the execution guidance during interface cleanup.
- Observable symptom: searching for `+mcp__codex_app update_plan` returned `Found 0 tools`; no directly exposed progress-plan tool was available.
- Impact: a structured plan could not be created through the documented tool surface.
- Recovery: continued the authorized repository work with concise progress updates.
- Prevention: use only exposed APIs; an absent planning tool must not block implementation.

- Date: 2026-11-10.
- Context: create a user-requested implementation chat in the current project.
- Intended action: discover the app's project-listing and chat-creation tools before using them.
- Observable symptom: searching for `+mcp__codex_app create_thread list_projects` returned `Found 0 tools`.
- Impact: discovery did not expose the requested tools; relying on that result alone would incorrectly prevent creating the chat.
- Likely cause: the deferred-tool inventory omitted the app namespace even though the tools remained directly available in the session. The underlying inventory mismatch is unconfirmed.
- Troubleshooting: called the already-exposed `mcp__codex_app.list_projects` tool directly; it succeeded. The directly exposed chat-status tool also returned the previous account implementation's completed status.
- Workaround: use the app tools already present in the session's available tool definitions when discovery returns no results. Do not invent APIs or infer that undiscovered tools are callable.
- Prevention: distinguish an empty discovery result from an actual capability failure; check the current exposed tool definitions before switching to computer-use workarounds or reporting a blocker.
