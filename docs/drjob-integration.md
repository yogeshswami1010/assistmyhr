# Dr.Job partner setup

1. Apply the ATS migrations to the central database and client workspaces.
2. Set DRJOB_API_USERNAME and DRJOB_API_PASSWORD on the server. Use dedicated
   values agreed with Dr.Job. Transfer them outside the public feed.
3. Refresh the Laravel configuration and routes if cached.
4. Enable Dr.Job in the job form for an open, public job in an eligible workspace.
5. Provide Dr.Job with /job-feeds/drjob.xml and ask them to post to the signed
   api-url from each listing, including its query string.

The application endpoint accepts HTTPS Basic Authentication, JSON applicant data,
and up to three Base64-encoded PDF, DOC, or DOCX files (10 MB each). A retry
for the same email and job returns the existing Dr.Job application ID.

Before launch, confirm the partner accepts the signed query string and that
resumes.content contains only the Base64-encoded file bytes. The sample in the
provided PDF appears malformed and contains HTTP response headers. Verify the
feed, application source, and résumé in a partner test before enabling live jobs.
