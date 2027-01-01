#!/usr/bin/env bash
# Wipes the preview back to the journey personas. Pilot users are removed:
# run bin/pilots.sh again afterwards. Asks before doing anything.
set -euo pipefail
cd "$(dirname "$0")/.."
read -r -p "This deletes everything pilot users did in the preview. Type RESET to continue: " answer
[ "$answer" = "RESET" ] || { echo "Nothing changed."; exit 1; }
# Jobs queued for the old data would act on the new rows: drop them first (S23.5).
for q in urgent default billing connections content bulk; do docker compose exec -T web php artisan queue:clear redis --queue="$q" --force || true; done
# Integration keys (HeyGen and others) survive the reset (S23.19).
docker compose exec -T web php artisan reos:preview:keep save
docker compose exec -T web php artisan migrate:fresh --force
docker compose exec -T web php artisan reos:preview:keep restore
docker compose exec -T web php artisan db:seed --force
docker compose exec -T web php artisan cache:clear
docker compose restart worker worker-background || true
echo "The preview is back to the demo personas."
