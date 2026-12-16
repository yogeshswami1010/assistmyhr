# Trustii background checks

## Shared setup

1. Run the trustii_checks migration in every participating tenant database. Refresh the Laravel route, configuration and view caches after deployment.
2. In Super Admin > Settings > Trustii Background Checks, enter the HTTPS HR API base URL supplied by Trustii, the bearer token without the Bearer prefix, the package UUID and the invitation language. Use an API URL on trustii.co. If Trustii issues a different host, set TRUSTII_HR_BASE_URL on the server to that exact root and refresh the configuration cache.
3. Select Verify and save Trustii. The ATS calls GET /packages and checks the selected ID before replacing the shared settings. The account is encrypted using Laravel's application key in the central settings database. Leave the token blank only when keeping the same URL and token.
4. In Clients > Feature Access, enable Trustii Background Checks for each participating client. The switch controls both visibility and API access. Disabling it does not cancel pending checks.

All enabled clients use the same provider account, package, billing and invitation language. People who can access the shared Trustii dashboard may see checks from multiple clients. Restrict dashboard access accordingly. Keep the same account while checks are active.

Users with view and edit job application permissions can send invitations and refresh statuses. View-only users see setup guidance without screening records. Check history is scoped to the active workspace. Previously configured TRUSTII_USER_IDS restrictions remain limited to the original TRUSTII_TENANT_ID. Until an administrator saves shared settings, existing single-workspace installations use their original environment settings.

## Verification

Test with a sandbox account and controlled address. In Recruitment > Trustii Background Checks, open job applications and select a candidate. Confirm authorization before sending an invitation. Reopen the profile to refresh the status. Completed means the report is available for review in Trustii.

One request is reserved per application. For lingering Sending or Unconfirmed records, reconcile with Trustii using the request time and candidate email. An administrator can attach the verified inquiry UUID to the matching tenant/application record or clear the reservation only after confirming no inquiry exists. Do not change Trustii accounts while inquiries are active.
