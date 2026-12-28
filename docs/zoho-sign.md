# Zoho Sign for offer letters
## Connect from the client dashboard

Register one Server-based Application in https://api-console.zoho.com/ for the configured Zoho region.
Register the exact HTTPS callback https://assistmyhr.com/admin/document-sign/zoho/callback
(replace the origin for other deployments, omit workspace parameters). Set
`ZOHO_SIGN_OAUTH_CLIENT_ID` and `ZOHO_SIGN_OAUTH_CLIENT_SECRET` on the server and refresh
Laravel configuration. Keep the shared sender settings intact. Apply the existing workspace
sender migration before enabling connections. Redact callback query strings from access logs.

The workspace owner opens Document Sign, chooses Connect Zoho Sign and approves access
as the intended sender. For central Zoho billing, invite that user to your Zoho Sign
organization first. Connecting does not enroll a user or verify organization membership.
Use the same Zoho region as the platform. Reconnect with the original identity to retain
document access. Super Admin controls envelope allocations independently of Zoho billing.


1. Create a Zoho OAuth client in the same data center as your Zoho Sign organization. Generate an offline refresh token with `ZohoSign.documents.CREATE,ZohoSign.documents.READ,ZohoSign.documents.UPDATE`. Set the client ID, secret, refresh token, and regional suffix (for example, `in` for `sign.zoho.in`) in the ATS server environment. [Zoho OAuth setup](https://www.zoho.com/sign/api/oauth.html) · [Zoho data centers](https://www.zoho.com/sign/api/api-endpoint.html)
2. These are the default credentials for workspaces without an individual sender. Run `php artisan migrate --force`, then `php artisan saas:migrate --force` for SaaS deployments. Run `php artisan config:cache` after editing the server environment.
3. Set `ZOHO_SIGN_WEBHOOK_SECRET` and register a single callback at `https://YOUR-ATS-DOMAIN/zoho-sign-webhook` in Zoho Sign's API settings. Enable HMAC using the same secret and subscribe to **Sent**, **Completed by all**, decline, recall, and expiration. The ATS routes events by their Zoho request ID. If a callback is delayed, use **Refresh status** in **Document Sign**. [Zoho webhook security](https://help.zoho.com/portal/en/kb/zoho-sign/admin-guide/webhooks/articles/securing-zoho-sign-webhooks-with-hmac-authentication)
4. Set the applicant's status to **Hired**, open **Document Sign**, and select **Upload PDF**. Upload the PDF, then select **Open Zoho editor**. Place the signature, signing date, and any additional fields in Zoho, then click **Send**. Your Zoho Sign plan must support embedded sending. [Zoho embedded sending](https://www.zoho.com/sign/api/embedded-sending.html)
5. Zoho emails the signing link directly to the applicant. Once complete, use **Download signed PDF** in **Document Sign** to retrieve the signed document and completion certificate. Recall an active request in Zoho Sign to cancel it.

## Individual company senders

Apply the central migration with `php artisan migrate --force` during the normal deployment. Keep the original platform credentials for existing envelopes. New tenants and existing tenants without a saved sender continue using the shared account until connected.

1. In the same Zoho Sign organization and regional data center, create a separate sending user for each workspace. Set the user’s display name to the company name and restrict document access in Zoho. Confirm the user belongs to your shared organization before connecting it. AssistMyHR verifies the user email and document access, not organization membership.
2. Authorize that specific Zoho user for offline access. Request all four scopes together, using the [Zoho OAuth instructions](https://www.zoho.com/sign/api/oauth.html).

   `AaaServer.profile.READ,ZohoSign.documents.CREATE,ZohoSign.documents.READ,ZohoSign.documents.UPDATE`

3. In **Super Admin → Clients → select client → Features → Zoho Sign sender**, enter the primary Zoho email and the individual **refresh token**. For a separate OAuth Self Client, expand **Use a different OAuth client** and enter the matching client ID and secret. Otherwise the form uses the server’s client ID and secret. Use HTTPS. Never paste credentials into support tickets or chat.
4. Choose **Verify and save sender**. Verification reads the Zoho user profile and checks Zoho Sign access without sending a document. Credentials are encrypted using the Laravel application key. Saving a new token for the same Zoho user rotates credentials. Each user can belong to only one workspace. An existing connection cannot be reassigned to a different Zoho user because earlier documents remain tied to their creator.
5. Enable Document Sign and set the client’s envelope allowance as before. The shared allowance, reservations, usage and signed webhook are unchanged. Use a test recipient to check the company name in the invitation, signing screen and certificate before rollout. The app prefixes new document titles with the workspace name. Existing documents retain their original titles and sending accounts. A configured sender with a failed refresh cannot send through the shared account.

### Recipient-visible names

In Zoho Sign’s [email templates](https://help.zoho.com/portal/en/kb/zoho-sign/admin-guide/branding-and-customization/articles/customizing-email-templates-in-zoho-sign), use `$SENDER_NAME$` for the individual sender and `$DOCUMENT_NAME$` for the prefixed document title. `$ORG_NAME$` refers to the shared organization. A different logo, company identity or sending email may require a [Zoho Sign brand](https://help.zoho.com/portal/en/kb/zoho-sign/admin-guide/branding-and-customization/articles/zoho-sign-brands). This integration does not switch Zoho brands or modify certificate details. Verify the actual Zoho output for each workspace.

For a trial with your own test recipient, set `ZOHO_SIGN_TESTING=true`. Zoho applies a permanent test watermark to documents sent in this mode. [Zoho API testing](https://www.zoho.com/sign/api/getting-started-with-zoho-sign-api.html)

For a staging test without a refresh token, generate a temporary token in **Zoho Sign → Developer settings → API token - development** and set `ZOHO_SIGN_DEVELOPMENT_TOKEN` on the ATS server. Set `ZOHO_SIGN_TESTING=true` and run `php artisan config:cache`. The token expires after 60 minutes and is ignored when testing is off. For production, use the refresh token from **API token - deployment** and remove the development token from the server environment. [Zoho API token setup](https://www.zoho.com/sign/api/quick-start-with-zoho-sign-api.html)
