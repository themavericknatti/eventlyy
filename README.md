# ✨ Ace PHP MVC Framework

Ace Core Framework
Copyright © 2026 Celio Natti
Released under the MIT License.

## Social sign-in setup

Google and X sign-in are available on the login and registration pages. Configure the following values in `.env`:

```dotenv
GOOGLE_OAUTH_CLIENT_ID=
GOOGLE_OAUTH_CLIENT_SECRET=
X_OAUTH_CLIENT_ID=
X_OAUTH_CLIENT_SECRET=
```

Set `APP_URL` to the canonical public URL of the application, then register these exact authorized redirect URIs with the providers:

- Google: `{APP_URL}/auth/social/google/callback`
- X: `{APP_URL}/auth/social/x/callback`

For Google, enable the OpenID Connect scopes `openid`, `email`, and `profile`. For X, enable OAuth 2.0 Authorization Code with PKCE and the `users.read` and `users.email` scopes; X must return the account's confirmed email. Both providers only link to an existing account when they assert a verified email address.

Run `php ace migrate` after deployment so the `user_social_accounts` table is created. OAuth requests require outbound HTTPS access and PHP's HTTPS stream wrapper with peer verification enabled.

## Production email delivery

Configure the production SMTP settings in `.env`, then run `php ace migrate` after deployment. Schedule the queue worker every minute so queued emails are processed independently of customer browser requests:

```cron
* * * * * /usr/local/bin/php /absolute/path/to/eventlyy/ace email:queue 20
```

The HTTP worker at `/cron/process-email-queue` is also available for hosting providers that cannot run the CLI command. Set a long random `EMAIL_QUEUE_CRON_SECRET` in `.env` and send it as an `Authorization: Bearer <secret>` header. Do not put the secret in the URL.

With `APP_ENV=development`, queued messages are processed immediately during the request so local testing does not require a cron worker. If the SMTP host is a sandbox service, view test messages in that provider's inbox rather than expecting delivery to attendee mailboxes.

## Support form abuse controls

The public support form silently discards submissions with the hidden honeypot filled, rejects messages consisting only of repeated “test” words, and limits accepted submissions to five per IP and two per email per hour. Hashed rate-limit counters are stored under `storage/cache/support-submissions`, so the web process needs write access to `storage`. Client IPs are taken from `REMOTE_ADDR`; do not trust forwarded-IP headers unless the proxy is explicitly configured as trusted. Multi-instance deployments need shared rate-limit storage.

## QR scanner assets

The host/admin and event-security scanners use the locally bundled ZXing browser decoder. After changing its dependency or source entry point, regenerate the browser asset with `npm install` and `npm run build:scanner`. Camera scanning requires HTTPS on production and must be started by tapping the camera button; manual entry and photo upload remain available.
