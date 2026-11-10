# XAMPP unavailable during visual review

- Context: Inspect the existing Econsave website in a browser to assess optical alignment across desktop and mobile layouts.
- Symptom: A request to `http://localhost/econsave/` failed with `The request was canceled due to the configured HttpClient.Timeout of 3 seconds elapsing.` No Apache or MySQL processes were running.
- Impact: Rendered pages could not be inspected initially. Source review continued while the local service dependency was identified.
- Cause: XAMPP services were stopped.
- Troubleshooting: Confirmed PHP was installed and inspected the project setup instructions. Considered rendering the existing views with seeded data as a temporary preview, but did not create that preview.
- Resolution: The user started XAMPP. A subsequent request returned HTTP 200 with the expected Econsave Marketplace title; Apache and MySQL processes were present.
- Prevention: Before a visual review, check the documented local URL and whether Apache and MySQL are running. Prefer the existing live installation when available. If unavailable, distinguish source findings from rendered evidence and use an isolated preview only when needed.
