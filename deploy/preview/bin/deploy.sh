#!/usr/bin/env bash
# Builds the preview image from the current checkout and (re)starts it.
# First run: generates the app and credentials keys, migrates and seeds.
# Later runs: migrates only, so pilot users' data stays.
set -euo pipefail
here="$(cd "$(dirname "$0")/.." && pwd)"
root="$(cd "$here/../.." && pwd)"
cd "$here"

[ -f .env ] || { echo "Copy .env.example to .env and fill it in first."; exit 1; }
for key in POSTGRES_PASSWORD DB_PASSWORD REVERB_APP_SECRET MEILISEARCH_KEY REOS_DEMO_PASSWORD CLOUDFLARE_TUNNEL_TOKEN; do
  if grep -q "^${key}=CHANGE-ME" .env; then echo "Set ${key} in deploy/preview/.env."; exit 1; fi
done

# A value with a $ must be in single quotes, or bash and Docker read "$1234" as a variable and the
# demo personas get a different password from the one people type (S23.5).
if grep -Eq "^[A-Z_]+=[^'].*\\$" .env; then
  echo "::warning::A value in deploy/preview/.env has a \$ outside single quotes: $(grep -Eo "^[A-Z_]+=[^'].*\\$" .env | cut -d= -f1 | tr '\n' ' ')- write it as KEY='value'."
fi

# shellcheck source=/dev/null
set -a; . ./.env; set +a
tag="$(git -C "$root" rev-parse --short HEAD)"
docker build -f "$here/Dockerfile" -t "reos-preview:$tag" -t reos-preview:latest \
  --build-arg VITE_REVERB_APP_KEY="$REVERB_APP_KEY" --build-arg VITE_REVERB_HOST="$REVERB_HOST" \
  --build-arg VITE_REVERB_PORT="$REVERB_PORT" --build-arg VITE_REVERB_SCHEME="$REVERB_SCHEME" "$root"

run() { docker compose run --rm --no-deps web "$@"; }
docker compose up -d postgres redis meilisearch mailpit

if grep -q '^APP_KEY=CHANGE-ME' .env; then
  sed -i "s|^APP_KEY=.*|APP_KEY=$(run php artisan key:generate --show --no-interaction | tail -1)|" .env
  sed -i "s|^REOS_CREDENTIALS_KEY=.*|REOS_CREDENTIALS_KEY=$(run php artisan reos:credentials:key --show | tail -1)|" .env
  run php artisan migrate --force --seed
else
  run php artisan migrate --force
fi
# Website pages that are new in this release (S22); pages already edited stay as they are.
run php artisan reos:site:defaults

REOS_PREVIEW_TAG="$tag" docker compose up -d --remove-orphans

# Caddy reads its file once, and a git update replaces the file it has open: restart it
# when the Caddyfile changed (S23.17, the visitor's real address), a second's pause.
caddy_hash="$(sha256sum Caddyfile | cut -d' ' -f1)"
if [ "$(cat .caddyfile.sha256 2>/dev/null || true)" != "$caddy_hash" ]; then
  docker compose restart caddy
  echo "$caddy_hash" > .caddyfile.sha256
fi
# Old images and build cache pile up with every deploy (about 1.8 GB each, S23.18): keep this
# release and the two before it, so going back one version stays a quick re-tag.
bash "$here/bin/tidy.sh" || echo "::warning::Image clean-up failed; the deploy itself is fine."
echo "REOS preview $tag is starting at ${APP_URL}."
