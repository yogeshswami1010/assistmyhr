# Trustii candidate screening

Run the trustii_checks migration in the target tenant database before enabling the feature. Configure the server environment using the TRUSTII entries in .env.example and refresh the Laravel config cache.

- TRUSTII_TENANT_ID selects one tenant. TRUSTII_USER_IDS is a comma-separated list of recruiter IDs in that tenant. Each must have view and edit job application permissions.
- TRUSTII_HR_BASE_URL is the HTTPS HR API root supplied by Trustii, including any API version path and excluding /inquiries. Use the matching environment token in TRUSTII_TOKEN and package UUID in TRUSTII_PACKAGE_ID. Keep the token out of source control.
- TRUSTII_LANGUAGE supports EN and FR. Confirm the selected package and candidate authorization before sending.

In Super Admin, open the client, select Feature Access, enable Trustii Background Checks and save. It defaults to off. Disabling it blocks new requests and status refreshes without cancelling existing inquiries.

After deployment, refresh Laravel configuration, route and view caches. Users with permission to view applications can open Recruitment > Trustii Background Checks to check setup. Active profiles in Job Applications, Candidate Database and Candidate Marketing link to this page when setup or recruiter access is incomplete. Only authorized recruiters can view screening statuses and send or refresh invitations.

Test with a sandbox account and a controlled email address first. From a candidate profile, confirm the invitation, reopen the profile and refresh the status. Verify an unauthorized user cannot see any check details or send an invitation. Review results in Trustii. Completed indicates report availability only.

One request is reserved per application. For lingering Sending or Unconfirmed records, reconcile with Trustii using the request time and candidate email. An administrator can attach the verified inquiry UUID to the matching tenant/application record or clear the reservation only after confirming no inquiry exists. Do not change Trustii accounts while inquiries are active.
