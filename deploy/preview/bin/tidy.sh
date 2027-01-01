#!/usr/bin/env bash
# Frees disk after a deploy (S23.18). Keeps the reos-preview image in use and the two newest
# before it, then removes dangling images and build cache older than two days. It never
# touches containers, volumes (the database, uploads, search), backups or project files.
#   bash deploy/preview/bin/tidy.sh           # clean up now (deploy.sh runs this)
#   bash deploy/preview/bin/tidy.sh --dry-run # only list what would go
set -euo pipefail
dry=false; [ "${1:-}" = "--dry-run" ] && dry=true

in_use="$(docker ps -a --format '{{.Image}}' | sort -u)"
# Newest first; the first three tags stay, plus anything a container uses.
mapfile -t tags < <(docker images reos-preview --format '{{.CreatedAt}}\t{{.Tag}}' | grep -v $'\tlatest$' | sort -r | cut -f2)
removed=0
for i in "${!tags[@]}"; do
  ref="reos-preview:${tags[$i]}"
  if [ "$i" -lt 3 ] || grep -qxF "$ref" <<<"$in_use"; then continue; fi
  if $dry; then echo "would remove $ref"; else docker image rm "$ref" >/dev/null && removed=$((removed + 1)); fi
done

if ! $dry; then
  docker image prune -f >/dev/null
  docker builder prune -f --filter until=48h >/dev/null
  echo "Removed $removed old reos-preview image(s); $(df -h / | awk 'NR==2 {print $4}') free on /."
fi
