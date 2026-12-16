#!/usr/bin/env bash
# Keeps the demo personas' password the one people use (S23.5).
#
# The deploy and reset workflows pass the GitHub secret REOS_DEMO_PASSWORD as
# DEMO_PW_B64 (base64). When it's set, this writes it into .env (in single
# quotes, so a $ or ! is kept as typed) and recreates the app containers if
# they hold a different value. Either way it stops the rebuild when the app's
# password is empty or doesn't match, so the personas are never reseeded
# with a password nobody knows.
set -euo pipefail
cd "$(dirname "$0")/.."

current() { docker compose exec -T web printenv REOS_DEMO_PASSWORD </dev/null 2>/dev/null || true; }

if [ -n "${DEMO_PW_B64:-}" ]; then
  want="$(printf '%s' "$DEMO_PW_B64" | base64 -d)"
  case "$want" in
    *"'"*) echo "::error::REOS_DEMO_PASSWORD can't contain a single quote."; exit 1 ;;
  esac

  if [ "$(current)" != "$want" ]; then
    echo "Setting the demo password from the GitHub secret."
    tmp="$(mktemp)"
    grep -v '^REOS_DEMO_PASSWORD=' .env > "$tmp" || true
    printf "REOS_DEMO_PASSWORD='%s'\n" "$want" >> "$tmp"
    cat "$tmp" > .env
    rm -f "$tmp"
    docker compose up -d --force-recreate web worker worker-background scheduler reverb </dev/null
    for _ in $(seq 1 30); do
      [ "$(current)" = "$want" ] && break
      sleep 2
    done
  fi

  if [ "$(current)" != "$want" ]; then
    echo "::error::The app doesn't have the demo password from the GitHub secret. Check deploy/preview/.env."
    exit 1
  fi
  echo "The demo password matches the GitHub secret."
else
  if [ -z "$(current)" ]; then
    echo "::error::REOS_DEMO_PASSWORD is empty in the app. Set it in deploy/preview/.env or as the GitHub secret REOS_DEMO_PASSWORD."
    exit 1
  fi
  echo "::warning::No REOS_DEMO_PASSWORD secret in GitHub: the demo uses whatever deploy/preview/.env says."
fi
