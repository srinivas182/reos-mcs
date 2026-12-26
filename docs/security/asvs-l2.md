# OWASP ASVS 4.0.3 level 2: REOS checklist

Sprint 19.2 (A19.2a, ADR 0097). This is what REOS does for each ASVS chapter at
level 2 and where the proof is. Every row points at code or a test that a
reviewer can open. The external pen test (in the AWS phase, see
`docs/sprints/S19-spec.md` §0) checks this list from outside; its findings get
recorded at the end of this file.

Status: **Met** = in place, with a test or a check in CI. **Ops** = depends on
how production is run; the runbook named covers it. **AWS** = checked in the
AWS phase.

## V1 Architecture

| Item | Status | Evidence |
| --- | --- | --- |
| 1.1 Secure development lifecycle, threat model per feature | Met | Sprint specs (`docs/sprints/SNN-spec.md`) and ADRs (`docs/adr/`) record each feature's risks; PR template asks for the journey screen and tests |
| 1.2 Authentication architecture: one place | Met | Fortify (`app/Providers/FortifyServiceProvider.php`) and `app/Services/Identity` for web and phone sign-in; Sanctum tokens for `/api/v1`; SSO in `app/Sso` |
| 1.4 Access control enforced on the server, deny by default | Met | Tenancy row-level security (`app/Tenancy/RowLevelSecurity.php`, `reos:tenancy:check` in CI), role middleware on every route group |
| 1.5 Input and output architecture | Met | Form Requests for all input; API resources for all output (CLAUDE.md) |
| 1.6 Cryptographic architecture: keys outside code | Met | `APP_KEY`, `REOS_CREDENTIALS_KEY` from the environment; vault in `app/Integrations/Credentials` |
| 1.14 Configuration: separation of tenants | Met | Organisations are tenants; the tenant context is set once per request or job and enforced twice, in code and by PostgreSQL row-level security (ADR 0015) |

## V2 Authentication

| Item | Status | Evidence |
| --- | --- | --- |
| 2.1.1 Passwords at least 12 characters (production) | Met | `Password::defaults` in `AppServiceProvider` (min 12, mixed case, numbers, symbols) |
| 2.1.7 Breached-password check | Met | `->uncompromised()` (Have I Been Pwned k-anonymity) |
| 2.2.1 Anti-automation on sign-in | Met | `login`, `sign-in`, `two-factor`, `passkeys`, `phone-code` rate limiters; 10 wrong passwords for one email from any address pause password sign-in for the hour (`FailedSignIns`, S23.17); `register`, `password-email` and `password-reset` limiters on the routes Fortify leaves open; the preview passes the visitor's real address (Caddy `CF-Connecting-IP`), so limits are per visitor |
| 2.2.3 Notify on security changes | Met | `NewDeviceSignIn` notification from `SignInRecorder`; `AccountSecurityNotice` when the password is changed or reset and after 10 wrong passwords (S23.17); devices listed and signed out in Settings |
| 2.5.2 No account enumeration | Met | "Forgot password" answers the same for any email (`PasswordResetLinkAnswer`, S23.17) |
| 2.3 Authenticator lifecycle: reset links expire | Met | Password broker `expire => 60` (`config/auth.php`) |
| 2.4 Credential storage: bcrypt/argon | Met | Laravel `Hash`, bcrypt with `BCRYPT_ROUNDS=12` |
| 2.7 Out-of-band codes: short-lived, rate-limited | Met | Phone codes: `phone-code` limiter, and a 15-minute lock after too many wrong codes (`PhoneSignIn`) |
| 2.8 One-time passwords (TOTP) | Met | Fortify two-factor; secret and recovery codes encrypted |
| 2.9 Passkeys (WebAuthn) | Met | Fortify passkeys |

## V3 Session management

| Item | Status | Evidence |
| --- | --- | --- |
| 3.2 New session on sign-in | Met | Fortify regenerates the session |
| 3.3 Session timeout | Met | `SESSION_LIFETIME` (120 min idle); phone tokens revocable per device (`DeviceSessions`) |
| 3.4 Cookie flags: Secure, HttpOnly, SameSite | Met / Ops | `config/session.php` (http_only, same_site lax); `SESSION_SECURE_COOKIE=true` in deploy env; `SESSION_ENCRYPT=true` |
| 3.5 Token-based sessions revocable | Met | Sanctum tokens listed and revoked per device (`DeviceSessions`); account deletion revokes all |
| 3.3.3 Sign out everywhere after a password change | Met | `PasswordChanges` (S23.17): phone tokens revoked, "remember me" replaced, other browsers signed out by `AuthenticateWebSession` |
| 3.7 Re-authentication for sensitive actions | Met | `ConfirmIdentity` (recent password confirmation) on tenant admin and compliance routes (`routes/admin.php`) |

## V4 Access control

| Item | Status | Evidence |
| --- | --- | --- |
| 4.1 Least privilege; deny by default | Met | Role chips and route middleware per role; `QueryBudgetTest` and feature tests hit every endpoint per persona |
| 4.2 IDOR: records scoped to tenant and owner | Met | `BelongsToTenant`, `HasPersonalRows`, PostgreSQL RLS; `reos:tenancy:check` fails CI on an unscoped table |
| 4.3 Admin interfaces protected | Met | Brokerage, school and association endpoints in `/api/v1` need two-step too (`EnsureApiAdminTwoStep`, S23.17). Admin routes need `EnsureAdminTwoStep`, a permission (`can:tenants.manage`, `can:audit.view`) and `ConfirmIdentity`, and are rate-limited; support access needs the customer's grant (`SupportAccessStatus`) |

## V5 Validation, sanitising and encoding

| Item | Status | Evidence |
| --- | --- | --- |
| 5.1 Input validation on the server | Met | Form Requests on every write endpoint |
| 5.2 Sanitising HTML from users | Met | Rich text stored as structured blocks; no user HTML is rendered. The only `dangerouslySetInnerHTML` is the server-made 2FA QR SVG |
| 5.3 Output encoding / injection | Met | React escapes by default; Blade `{{ }}`; Eloquent binding. Raw SQL uses constant fragments with bound values (`KnowledgeSearch`, `PlatformOverview`) |
| 5.5 Deserialisation | Met | JSON only; no `unserialize` of user input |

## V6 Stored cryptography

| Item | Status | Evidence |
| --- | --- | --- |
| 6.1 Sensitive data encrypted at rest | Met | `encrypted` casts (invitation secrets, offline keys, portal tokens, SSO secrets, contract text, 2FA secrets); vault ciphertext |
| 6.2 Approved algorithms | Met | AES-256-CBC with HMAC-SHA256 for Laravel encryption (`config/app.php`); AES-256-GCM for the credential vault (`CredentialCipher`) |
| 6.4 Key rotation | Met | `reos:secrets:reencrypt` (app key), `reos:credentials:rekey` (vault); `SecretsRotationTest`; runbook `docs/security/secrets-rotation.md` |

## V7 Errors and logging

| Item | Status | Evidence |
| --- | --- | --- |
| 7.1 No secrets or personal data in logs | Met | Sentry `send_default_pii => false` (`MonitoringRuntime`); vault values never logged |
| 7.2 Security events logged | Met | `AuditLogger` writes `AuditEvent` rows (integration changes, people and tenant admin, data exports); exported from Admin › Compliance |
| 7.4 Generic errors to users | Met | `APP_DEBUG=false` in deploy env; error pages are translated messages |

## V8 Data protection

| Item | Status | Evidence |
| --- | --- | --- |
| 8.1 No caching of sensitive responses | Met | Every `/api/*` answer is `Cache-Control: no-store, private` unless the endpoint set a private max-age (`SecurityHeaders`, tested); offline data encrypted on the phone (`OfflineGrant`) |
| 8.3 Personal data: export and delete | Met | Privacy centre (`docs/privacy/`), data export and account deletion |

## V9 Communications

| Item | Status | Evidence |
| --- | --- | --- |
| 9.1 TLS everywhere; HSTS | Met / AWS | `SecurityHeaders` sends HSTS on HTTPS; TLS 1.2+ at the load balancer (AWS phase) |
| 9.2 Server-to-vendor TLS verified | Met | Laravel HTTP client verifies certificates; no `verify => false` |

## V10 Malicious code

| Item | Status | Evidence |
| --- | --- | --- |
| 10.3 Dependencies with known vulnerabilities | Met | `composer audit` and `pnpm audit --prod --audit-level high` in CI quick checks |
| 10.3.2 Integrity of releases | Met / AWS | Frozen lockfiles; images built only by CI from main; image signing in the AWS phase |

## V11 Business logic

| Item | Status | Evidence |
| --- | --- | --- |
| 11.1 Anti-automation on costly flows | Met | Per-tenant fair queues (`FairPerTenant`, ADR 0096); AI credits and API rate limit per tenant (`TenantLimits`); throttles on every admin write |

## V12 Files and resources

| Item | Status | Evidence |
| --- | --- | --- |
| 12.1 Upload size limits | Met | `max:` rules on every file field (e.g. contracts 20 MB) |
| 12.2 File type checked by content | Met | `mimetypes:` plus `extensions:` rules |
| 12.4 Stored outside the web root; served signed | Met | S3 (SeaweedFS locally), signed temporary URLs |
| 12.5 Malware scanning | Met | ClamAV: `ScanDealFile`, `ScanMessageAttachment`, `ScanCertificate`, lesson files (`ModuleSources`), and `ScanStoredFile` for every other upload kept as sent (S23.17); infected files deleted and audited |
| 12.6 Spreadsheet formula injection | Met | Every CSV export goes through `App\Support\Csv` (S23.17); `CsvExportsTest` fails on a new export that doesn't |

## V13 API and web services

| Item | Status | Evidence |
| --- | --- | --- |
| 13.1 One API, versioned | Met | `/api/v1`, OpenAPI by Scramble, generated client |
| 13.2 Rate limiting on the API | Met | `api` limiter per tenant and token (`TenancyServiceProvider`) |
| 13.2.3 CSRF on cookie sessions | Met | Laravel CSRF middleware on web, SameSite=Lax cookies; API uses bearer tokens |

## V14 Configuration

| Item | Status | Evidence |
| --- | --- | --- |
| 14.2 Dependencies pinned | Met | `composer.lock`, `pnpm-lock.yaml`, frozen installs in CI |
| 14.1.5 Secret and code scanning | Met | CI "Secret and code scanning" (S23.17): Gitleaks over the whole history (`.gitleaks.toml`) and Semgrep rules in `.semgrep/` (SQL built from variables, code execution, unserialize, TLS off, weak randomness, mass assignment, open redirects, unescaped HTML, `target=_blank`), with examples each rule must still catch |
| 14.3 No debug or version leaks | Met | `X-Powered-By` removed (`SecurityHeaders`); debug off in production |
| 14.4 HTTP security headers | Met | `SecurityHeaders`: CSP with per-request nonce, `frame-ancestors 'self'`, `object-src 'none'`, nosniff, Referrer-Policy, Permissions-Policy, COOP; `SecurityHeadersTest` |
| 14.5 Host header and CORS | Met | Laravel's default CORS: the API answers other origins only without cookies; it authenticates by bearer token, so a cross-origin page can't act as a signed-in person. Tenant hosts resolved from known domains only (ADR 0015) |

## Pen test findings

None yet. The external pen test runs against staging in the AWS phase. Each
finding goes here with its severity, the fix PR and the date it was closed.
Done when no high or critical finding is open.
