# Careers website applications

Use the existing Jobs API key from your careers website server or a serverless
function. The careers site renders the form, forwards submissions to the ATS,
and displays the result. It does not need to retain applicant data or résumés.
Keep the bearer key in server-side configuration and avoid logging request bodies.

Use the staging base URL from ATS settings. Send these headers on each request:

    Authorization: Bearer <jobs-api-key>
    X-ATS-Workspace: <workspace-slug>
    Accept: application/json

- GET /api/jobs retrieves job listings. Use each job's ID to link to your own
  application page. The existing ATS-hosted apply_url remains available.
- GET /api/jobs/{id}/application-form returns fields, required flags, job
  questions, upload limits, and the submission URL.
- POST /api/jobs/{id}/applications accepts multipart form data and saves the
  application in the ATS. Use the exact field names from the form endpoint.
  Submit custom question answers as answer[QUESTION_ID]. File answers use
  the same multipart field name. Display the applicable terms before collecting
  term_agreement. Location fields use the ATS country and state IDs.
- A successful submission returns HTTP 201 with status and msg. Display field
  errors from HTTP 422, and show an unavailable-job message for HTTP 404.
  A disabled or invalid key returns HTTP 401.

The ATS applies its existing duplicate-application settings. On a network
timeout, avoid silently replaying a submission. A client website which uses
only static hosting can add a forwarding serverless function without a database.

The copy-and-paste Jobs widget in ATS Settings is an alternative to a custom
integration. It displays job details and the application form inline and
submits to the same ATS intake handler. Existing widget embeds pick up the
updated behavior when the ATS deploys this version.
