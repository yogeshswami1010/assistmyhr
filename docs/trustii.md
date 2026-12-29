# Trustii background checks

## Shared setup

1. Run the trustii_checks migration in every participating tenant database. Refresh the Laravel route, configuration and view caches after deployment.
2. In Super Admin > Settings > Trustii Background Checks, enter only the full API token without the Bearer prefix. New demo keys starting with verif_demo_ use https://api.trustii.co/demo/hr/v1. For other new connections configure TRUSTII_HR_BASE_URL on the server (production https://api.trustii.co/hr/v1) and refresh the configuration cache. Existing shared connections keep their verified endpoint.
3. Select Verify and save Trustii. The ATS reads GET /packages without sending invitations. A single package is selected automatically. When there are several, choose one by name within five minutes. Existing settings retain the saved package if available. If it is missing, confirm a replacement. If none are available, create a package in Trustii or request access. Failed verification leaves any saved connection intact. The shared account is encrypted in the central settings database. Leave the token blank to reverify the saved account.
4. In Clients > Feature Access, enable Trustii Background Checks for each participating client. The switch controls both visibility and API access. Disabling it does not cancel pending checks.

All enabled clients use the same provider account, package and billing. All new invitations are sent in English. People who can access the shared Trustii dashboard may see checks from multiple clients. Restrict dashboard access accordingly. Keep the same account while checks are active.

Users with view and edit job application permissions can send invitations and refresh statuses. View-only users see setup guidance without screening records. Check history is scoped to the active workspace. Previously configured TRUSTII_USER_IDS restrictions remain limited to the original TRUSTII_TENANT_ID. Until an administrator saves shared settings, existing single-workspace installations use their original environment settings.

## Status webhook

1. Run the central migration `2026_12_30_000001_create_saas_trustii_inquiries` on the landlord database and refresh route and view caches. No new tenant columns are required.
2. In the same Trustii environment as the shared account, open Developers > Webhooks and add the HTTPS URL shown in Super Admin > Settings > Trustii Background Checks. Select `InquirySubjectStatusChanged` and optionally `InquirySubjectUpdated`. No API token belongs in the callback URL.
3. New confirmed invitations register their inquiry ID and workspace automatically. For an earlier check, use Refresh Trustii once to register it. Use a controlled sandbox candidate to confirm the saved status changes after a notification. Reopen the profile to see the latest saved status.

The public POST endpoint treats every delivery as untrusted. The published callback schema names a Trustii-Signature header but does not specify a verification algorithm. The ATS does not authenticate the sender or apply payload statuses. It uses a throttled lookup of a previously recorded inquiry, checks the workspace subscription and feature, and reads the status from Trustii with the server-side API token. An unknown inquiry or unrelated event is acknowledged without changing records. An API failure leaves the check unchanged and returns HTTP 503. Manual refresh remains available. Cancellation and creation events are not used to infer a status.

The webhook does not create screening packages or invite candidates. Configure package access separately before testing new invitations.

## Recent checks

Refresh status reads the latest inquiry state without sending a new invitation. The list displays the workspace timezone. For submitted and completed checks, Documents requests the list of supplied files on demand. Trustii documents the results endpoint for completed checks, so some uploads may be unavailable while a submission is being reviewed. The identity document is a separate request and may be restricted by the provider.

Only authorized recruiters with view and edit access to applications in the active Trustii workspace can open files. The ATS streams files with private, no-store headers and does not save them to candidate profiles. PDF and images open in a new tab when supported. Word files download. Handle downloads under your privacy policy.

## Verification

Test with a sandbox account and controlled address. In Recruitment > Trustii Background Checks, open job applications and select a candidate. Confirm authorization before sending an invitation. Reopen the profile to refresh the status. Completed means the report is available for review in Trustii.

One request is reserved per application. For lingering Sending or Unconfirmed records, reconcile with Trustii using the request time and candidate email. An administrator can attach the verified inquiry UUID to the matching tenant/application record or clear the reservation only after confirming no inquiry exists. Do not change Trustii accounts while inquiries are active.
