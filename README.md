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
