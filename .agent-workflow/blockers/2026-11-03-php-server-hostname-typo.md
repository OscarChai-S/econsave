# PHP development server hostname typo

- Date: 2026-11-03.
- Context: diagnose a supplied VS Code screenshot showing an attempt to start the PHP development server.
- Status: cause identified from the screenshot; corrected command provided, execution not verified.

## Symptom and impact

The terminal command is `php -S locahost:8080`. PHP reports `php_network_getaddresses: getaddrinfo for locahost failed: No such host is known` and `Failed to listen on locahost:8080`.

The server exits before serving the application.

## Cause and troubleshooting

The hostname `locahost` is a misspelling of `localhost`. The command and error both show the same misspelling, so no application code inspection or reproduction is needed to identify this immediate failure.

The screenshot also shows that the terminal is in a parent folder while the intended entry point is under `WIS-01/app`. The corrected hostname alone does not select that document root.

## Workaround and prevention

From the parent folder shown in the screenshot, use `php -S localhost:8080 -t .\WIS-01\app`. Alternatively, enter the application folder first and run `php -S localhost:8080`.

Read the hostname in address-resolution errors against the launch command before investigating application code. Confirm the document root separately. These commands were recommended from screenshot evidence and were not executed against that project.
