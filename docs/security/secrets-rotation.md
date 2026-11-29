# Rotating secrets

Runbook for operators (A19.2a, ADR 0097; ASVS 6.4). Rotate every secret
**once a year**, and **at once** when someone who knew it leaves or when it may
have leaked. Each rotation is done in this order: add the new secret, move the
data, retire the old one. No step signs people out or loses data.

Production secrets live in AWS Secrets Manager (AWS phase); on staging and
preview they live in the deploy environment. Never put a secret in the
repository, a ticket or a chat.

## 1. App key (`APP_KEY`)

Encrypts sessions, cookies and the encrypted columns: invitation secrets,
offline keys, client portal tokens, SSO client secrets, contract review text
and two-step secrets and recovery codes.

1. Make a new key: `php artisan key:generate --show`.
2. Set `APP_PREVIOUS_KEYS` to the current key (comma-separated if there are
   several), then set `APP_KEY` to the new one. Deploy. Laravel now encrypts
   with the new key and still reads data made with the old one, so nobody is
   signed out.
3. Run `php artisan reos:secrets:reencrypt`. It re-encrypts every encrypted
   column with the new key and lists how many values it changed in each. It
   stops with an error if any value can't be read with the keys it has; fix
   that before going on.
4. Wait for the longest session to expire (`SESSION_LIFETIME`, 2 hours), then
   remove `APP_PREVIOUS_KEYS` and deploy.
5. Note the date and who rotated it in the on-call log.

## 2. Credentials key (`REOS_CREDENTIALS_KEY`)

Encrypts the integration vault (vendor API keys) and connection tokens.

1. `php artisan reos:credentials:key --show` prints a new key. Move the
   current key into `REOS_CREDENTIALS_PREVIOUS_KEYS` and set the new one as
   `REOS_CREDENTIALS_KEY`. Deploy. (On a machine with a `.env` file,
   `reos:credentials:key --rotate` does both edits.)
2. `php artisan reos:credentials:rekey` re-encrypts everything in the vault
   and every connection token.
3. Remove `REOS_CREDENTIALS_PREVIOUS_KEYS` and deploy.

## 3. Database and Redis passwords

1. Create a second database role with the same grants as `reos_app` (or, on
   RDS, use Secrets Manager's alternating-users rotation).
2. Point `DB_USERNAME` / `DB_PASSWORD` at it and deploy; check
   `/api/v1/health`.
3. Change the old role's password (or drop it).
4. Redis: set a new `requirepass` alongside the old one with ACL users
   (`ACL SETUSER`), switch `REDIS_PASSWORD`, deploy, then remove the old user.

## 4. Vendor keys

Every vendor account is in `docs/integrations/register.yaml`, with who owns it.
For each:

1. Make a new key in the vendor's console (most allow two at once).
2. Paste it in Settings › Integrations (it goes into the vault, never `.env`).
3. Press **Test**; when it passes, revoke the old key at the vendor.

Webhook signing secrets follow the same order: add the new secret at the
vendor, save it in Settings › Integrations, then remove the old one.

## 5. Signing keys

- **Apple and Google (app stores):** managed by EAS; rotate there and update
  the register entry.
- **Passkeys:** nothing to rotate on the server (only public keys are kept).

## Checking it worked

- `php artisan reos:secrets:reencrypt` a second time changes every value again
  but must finish without errors.
- Sign in on the web and the phone; open a contract review; press **Test** on
  an integration.
- `tests/Feature/Security/SecretsRotationTest.php` proves steps 1.2–1.4 in CI.
