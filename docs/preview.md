# The preview environment

A small private copy of REOS for usability checks with pilot users (Sprint 7, P7.0). It isn't staging or production. The AWS build stays at the end, as decided on 20 November 2026.

What's different from a normal install:
- **Private.** Nothing listens on the internet. Cloudflare Tunnel carries traffic in, and Cloudflare Access asks for an email one-time code before a browser reaches REOS. REOS's own sign-in still applies.
- **Nothing goes out.**
  - Every integration runs on its simulator.
  - Email lands in the Mailpit container.
  - Texts and pushes land in the simulators' outboxes.
  - Video rooms are simulated name tiles.
- **No two-step for admins.** On a preview server, admin roles (super admin, brokers, school and association admins) reach their back office without an authenticator app, so testers can try every role. Production always requires two-step; the preview switch is ignored there.
- **One code for everything.** Any code REOS asks for (phone verification, texts) is `123456`. A banner on every web and phone screen says so, and says it's a preview.
- **Test data only.** It's seeded with the journey personas. Pilot users get their own accounts next to them. It's wiped after Sprint 7.

Switched on by `REOS_PREVIEW=true` (never on in production, even if set). Files: `deploy/preview/`.

## 1. What you need

| Need | Notes |
| --- | --- |
| A Linux server with Docker | 2 vCPU and 4 GB RAM is enough for 40 people at once. Any provider; no inbound ports need opening. |
| A subdomain | `staging.realpod.app` (or another), on Cloudflare DNS. |
| A Cloudflare account | Zero Trust free plan (up to 50 users) covers the tunnel and Access. |
| An Expo account | To build the phone app for the pilot users' phones (section 5). |

## 2. Cloudflare (once)

1. **Tunnel:** Zero Trust › Networks › Tunnels › Create a tunnel (Cloudflared).
   - Copy its token into `CLOUDFLARE_TUNNEL_TOKEN`.
   - Add a public hostname: `staging.realpod.app` → `http://caddy:80`.
2. **Access for browsers:** Zero Trust › Access › Applications › Add (self-hosted) for `staging.realpod.app`.
   - Policy **Allow**, with an email list: the pilot users, Nelle, Mayura and the client.
   - Login method **One-time PIN**.
3. **The phone app can't answer Access's email code.** Add a second application for `staging.realpod.app/api` and one for `staging.realpod.app/app` (live updates), each with a **Bypass** policy for everyone. These paths still need a REOS sign-in, and REOS rate-limits them.

## 3. Install and update

```bash
git clone https://github.com/srinivas182/reos-mcs.git && cd reos-mcs
cp deploy/preview/.env.example deploy/preview/.env
# Fill in every CHANGE-ME except APP_KEY and REOS_CREDENTIALS_KEY (generated on the first run).
deploy/preview/bin/deploy.sh
```

- The first run builds the image, generates the keys, creates the database and seeds the personas.
- Later runs (`git pull && deploy/preview/bin/deploy.sh`) migrate only, so the pilot users' data stays.
- Run every `docker compose …` command from `deploy/preview` (for example `cd /opt/realpod/deploy/preview`): that's where the compose file is.
- **Demo data for every role (S23.1).** To add it to a server that was seeded earlier, run `docker compose exec web php artisan db:seed --force`, then `docker compose exec web php artisan reos:demo:password` (seeding resets the personas to the default demo password). Each part skips itself when its data is already there, so it's safe to run again. For a completely fresh demo: `docker compose exec web php artisan migrate:fresh --seed --force` (this wipes everything, pilot users included).
- **Nightly backup:** add `0 3 * * * /path/to/reos-mcs/deploy/preview/bin/backup.sh` to the server's crontab. It keeps seven days.

### HTTPS behind Cloudflare (S23.4)

`APP_URL` in `deploy/preview/.env` must be `https://realpod.app`, the real address. The app containers trust Caddy's forwarded headers (`TRUSTED_PROXIES=*` in `compose.yaml`), so requests are known to be https and every redirect and shared link is https. If buttons seem to do nothing, or the browser console says "violates the Content Security Policy" for an `http://` address, check these two settings.

### The visitor's real address (S23.17)

Only the tunnel reaches Caddy, so on its own the app would see the tunnel's address for every visitor, and every per-address limit (sign-in, reset links, registering) would be shared by everyone. `deploy/preview/Caddyfile` trusts the private Docker network and reads the visitor's address from Cloudflare's `CF-Connecting-IP` header (Cloudflare overwrites any copy a visitor sends), then passes it on as `X-Forwarded-For`. Caddy publishes no port, so nobody can reach it around Cloudflare. `deploy.sh` restarts Caddy when the Caddyfile changes. To check: sign in, open Settings › Your devices on the web or the audit log, and the address shown should be yours, not `172.x`.

### Nelle's lesson videos and integration keys (S23.19)

- **HeyGen:** in Super admin › Integrations › HeyGen, paste the API key from the course lead's HeyGen account (Settings › API) and her digital twin's look ID in "Course lead avatar ID", then switch it to Test or Live. RealPod's own courses (the Texas exam prep) are then presented by her twin, between RealPod's title and closing cards (`public/brand/video`).
- **Renders are paid once:** a finished video is kept by script, presenter and language (`platform/render-cache` on the storage volume). Installing the same lessons again, as every demo reset does, reuses it at no cost. A changed line renders that lesson again.
- **Resets keep the keys:** the nightly reset and `bin/reset.sh` run `reos:preview:keep save`, `migrate:fresh`, `reos:preview:keep restore`, then seed, so integration modes and keys survive and the demo content is made with them. The first time, renders take a few minutes per lesson; lessons whose video is still on its way stay in Nelle's review until the next reset publishes them.

### Disk space (S23.18)

Every deploy builds a new image of about 1.8 GB. After each deploy, `bin/tidy.sh` keeps the image in use and the two before it (so going back one version is a quick re-tag), removes dangling images and build cache older than two days, and prints the free space. It never touches containers, volumes (database, uploads, search), backups or project files. `bash deploy/preview/bin/tidy.sh --dry-run` lists what it would remove. Container logs are capped at 3 × 10 MB per service in `compose.yaml`.

### Automatic deploys (S23.3)

Every merge to main deploys itself (`.github/workflows/deploy-preview.yml`). GitHub connects to the server over SSH, moves the checkout to the merged commit (fast-forward only) and runs `deploy/preview/bin/deploy.sh`, then checks `https://realpod.app/up`. It never reseeds, so data and the demo password stay. One deploy runs at a time. To redeploy main by hand: Actions › Deploy preview › Run workflow.

One-time setup, on the server as root:

1. Make a key just for deploys, and let it in:
   ```bash
   ssh-keygen -t ed25519 -N '' -C 'github-deploy realpod' -f ~/.ssh/github_deploy
   cat ~/.ssh/github_deploy.pub >> ~/.ssh/authorized_keys
   ```
2. Print what GitHub needs, one at a time, and copy each straight into GitHub (never into chat or email):
   ```bash
   cat ~/.ssh/github_deploy          # → secret PREVIEW_SSH_KEY (the whole block, BEGIN to END)
   ssh-keyscan -t ed25519 <server-ip> # → secret PREVIEW_SSH_KNOWN_HOSTS (the line starting with the IP)
   ```
3. In GitHub: the repository › Settings › Secrets and variables › Actions › New repository secret. Add `PREVIEW_SSH_HOST` (the droplet's IP address), `PREVIEW_SSH_USER` (`root`), `PREVIEW_SSH_KEY` and `PREVIEW_SSH_KNOWN_HOSTS`.
4. Optional: repository variables `PREVIEW_APP_DIR` (default `/opt/realpod`) and `PREVIEW_URL` (default `https://realpod.app`).
5. Test it: Actions › Deploy preview › Run workflow. It takes about five minutes. Until the secrets are set, each run says "Deploy skipped" and passes.

To stop automatic deploys, delete `PREVIEW_SSH_KEY` (runs then skip) and remove the key's line from `~/.ssh/authorized_keys` on the server.

If a run stops at `git merge --ff-only`, someone changed files in the server's checkout: run `git status` in `/opt/realpod`, put the change in a pull request instead, then `git checkout -- .`.

## 4. Pilot users

Make a CSV with one row per person (participant ids as in `docs/usability/check-1.md`; no other personal details):

```csv
participant,name,email,role,language
P01,Maria Lopez,maria@example.com,candidate,es
P02,Tom Reed,tom@example.com,broker,en
```

- `role` is one of: candidate, agent, broker, mentor, instructor, school_admin, association_admin, provider.
- `language` is `en` or `es`.

Then run:

```bash
deploy/preview/bin/pilots.sh pilots.csv > pilot-passwords.csv
```

- Each person joins the same organisation as the persona for their role (Texas Realty School, Lone Star Realty and so on), with the same roles, so the journeys' relationships work.
- The output has each person's temporary password. Hand it over in person or by phone, never in the same email as the link. Delete the file afterwards.
- Add the same emails to the Cloudflare Access policy.

## 5. Phones

Pilot users need a development build of the app (Expo Go can't run REOS's video and push modules):

```bash
cd apps/mobile
npx eas-cli@latest build --profile preview --platform android   # an APK link to share
npx eas-cli@latest build --profile preview --platform ios       # internal distribution; register each iPhone first
```

The `preview` profile points the app at `https://staging.realpod.app`.

## 6. Resetting and removing

- **New demo password without a wipe:** `cd deploy/preview && docker compose exec web php artisan reos:demo:password` asks for it twice (hidden) and sets it on every demo account. Update `REOS_DEMO_PASSWORD` in `.env` too if you'll reset later.
- `deploy/preview/bin/reset.sh` wipes everything back to the personas. It asks first. Run `bin/pilots.sh` again afterwards.
- **After Sprint 7:**
  - run `docker compose -f deploy/preview/compose.yaml down -v` on the server;
  - delete the tunnel and the Access applications;
  - delete the server.

  The usability findings live in GitHub issues, not in the preview.

### Reset the demo from GitHub (S23.4)
Automatic: every night at 03:00 India time, and after any deploy whose merge changed the demo data (seeders, migrations, the simulated MLS). By hand: Actions › **Reset preview demo** › Run workflow, type `RESET`. It rebuilds the demo data from scratch over the same SSH secrets as the deploy (the same as `bin/reset.sh` on the server) and removes testers' changes and pilot users. The demo password is `REOS_DEMO_PASSWORD` from `deploy/preview/.env`.

